<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\MembershipLeaveReason;
use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use App\Exceptions\DomainException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use App\Support\TeamNameNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TeamMembershipService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly WaitlistService $waitlistService,
    ) {}

    public function createTeam(User $creator, string $name, ?string $description): Team
    {
        if ($creator->isAdmin()) {
            throw new DomainException(__('ecocity.errors.admin_cannot_join_team'), statusCode: 403);
        }

        $cleanName = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
        $normalizedName = TeamNameNormalizer::normalize($cleanName);

        return DB::transaction(function () use ($creator, $cleanName, $normalizedName, $description): Team {
            $existingMembership = TeamMembership::query()
                ->where('user_id', $creator->id)
                ->whereNull('left_at')
                ->with('team')
                ->lockForUpdate()
                ->first();

            if ($existingMembership !== null && $existingMembership->team !== null) {
                throw new DomainException(
                    __('ecocity.messages.already_in_team', ['team' => $existingMembership->team->name])
                );
            }

            $duplicateExists = Team::query()
                ->whereNull('disbanded_at')
                ->where('normalized_name', $normalizedName)
                ->exists();

            if ($duplicateExists) {
                throw new DomainException('Команда с таким названием уже существует.', field: 'name');
            }

            $team = Team::query()->create([
                'name' => $cleanName,
                'normalized_name' => $normalizedName,
                'description' => filled($description) ? trim((string) $description) : null,
            ]);

            TeamMembership::query()->create([
                'team_id' => $team->id,
                'user_id' => $creator->id,
                'is_captain' => true,
                'joined_at' => now(),
            ]);

            $this->cancelOtherPendingRequests($creator, null);

            $this->auditService->log(
                action: 'team.created',
                actor: $creator,
                subject: $team,
                newValues: ['name' => $team->name],
            );

            return $team;
        });
    }

    public function updateTeam(Team $team, User $captain, string $name, ?string $description): Team
    {
        $cleanName = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
        $normalizedName = TeamNameNormalizer::normalize($cleanName);

        return DB::transaction(function () use ($team, $captain, $cleanName, $normalizedName, $description): Team {
            /** @var Team $locked */
            $locked = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $duplicateExists = Team::query()
                ->whereNull('disbanded_at')
                ->where('normalized_name', $normalizedName)
                ->where('id', '!=', $locked->id)
                ->exists();

            if ($duplicateExists) {
                throw new DomainException('Команда с таким названием уже существует.', field: 'name');
            }

            $old = ['name' => $locked->name, 'description' => $locked->description];

            $locked->name = $cleanName;
            $locked->normalized_name = $normalizedName;
            $locked->description = filled($description) ? trim((string) $description) : null;
            $locked->save();

            $this->auditService->log(
                action: 'team.updated',
                actor: $captain,
                subject: $locked,
                oldValues: $old,
                newValues: ['name' => $locked->name, 'description' => $locked->description],
            );

            return $locked;
        });
    }

    public function applyToTeam(Team $team, User $user, ?string $comment = null): TeamJoinRequest
    {
        if ($user->isAdmin()) {
            throw new DomainException(__('ecocity.errors.admin_cannot_join_team'), statusCode: 403);
        }

        return DB::transaction(function () use ($team, $user, $comment): TeamJoinRequest {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->isDisbanded()) {
                throw new DomainException('Команда расформирована.');
            }

            $activeMembership = TeamMembership::query()
                ->where('user_id', $user->id)
                ->whereNull('left_at')
                ->with('team')
                ->first();

            if ($activeMembership !== null && $activeMembership->team !== null) {
                throw new DomainException(
                    __('ecocity.messages.already_in_team', ['team' => $activeMembership->team->name])
                );
            }

            $maxSize = (int) config('ecocity.max_team_size', 10);
            $currentCount = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->count();

            if ($currentCount >= $maxSize) {
                throw new DomainException(
                    __('ecocity.messages.team_full', ['team' => $lockedTeam->name, 'max' => $maxSize])
                );
            }

            $pendingExists = TeamJoinRequest::query()
                ->where('team_id', $lockedTeam->id)
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->exists();

            if ($pendingExists) {
                throw new DomainException(__('ecocity.errors.pending_request_exists'));
            }

            $cooldownHours = (int) config('ecocity.reapply_cooldown_hours', 24);
            $lastRejected = TeamJoinRequest::query()
                ->where('team_id', $lockedTeam->id)
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequestStatus::Rejected->value)
                ->whereNotNull('reviewed_at')
                ->orderByDesc('reviewed_at')
                ->first();

            if ($lastRejected !== null && $lastRejected->reviewed_at !== null) {
                $allowedAfter = $lastRejected->reviewed_at->copy()->addHours($cooldownHours);
                if (now()->lt($allowedAfter)) {
                    throw new DomainException(
                        __('ecocity.messages.reapply_cooldown', [
                            'team' => $lockedTeam->name,
                            'datetime' => DateTimeHelper::format($allowedAfter),
                        ])
                    );
                }
            }

            $joinRequest = new TeamJoinRequest([
                'team_id' => $lockedTeam->id,
                'user_id' => $user->id,
                'comment' => filled($comment) ? trim((string) $comment) : null,
            ]);
            $joinRequest->status = TeamJoinRequestStatus::Pending;
            $joinRequest->save();

            $captain = $lockedTeam->captainMembership()->with('user')->first()?->user;
            if ($captain !== null) {
                $captain->notify(new EcoCityNotification(
                    title: 'Новая заявка на вступление в команду',
                    message: 'Пользователь '.$user->name.' подал заявку в команду «'.$lockedTeam->name.'».',
                    url: '/teams/'.$lockedTeam->id,
                ));
            }

            $this->auditService->log(
                action: 'team.join_request_created',
                actor: $user,
                subject: $joinRequest,
                newValues: ['team_id' => $lockedTeam->id, 'user_id' => $user->id],
            );

            return $joinRequest;
        });
    }

    public function withdrawJoinRequest(TeamJoinRequest $joinRequest, User $user): void
    {
        DB::transaction(function () use ($joinRequest, $user): void {
            /** @var TeamJoinRequest $locked */
            $locked = TeamJoinRequest::query()->whereKey($joinRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $user->id) {
                abort(403);
            }

            if ($locked->status !== TeamJoinRequestStatus::Pending) {
                throw new DomainException(__('ecocity.errors.request_not_pending'));
            }

            $locked->status = TeamJoinRequestStatus::Withdrawn;
            $locked->reviewed_at = now();
            $locked->save();

            $this->auditService->log(
                action: 'team.join_request_withdrawn',
                actor: $user,
                subject: $locked,
                oldValues: ['status' => TeamJoinRequestStatus::Pending->value],
                newValues: ['status' => TeamJoinRequestStatus::Withdrawn->value],
            );
        });
    }

    public function approveJoinRequest(TeamJoinRequest $joinRequest, User $captain): void
    {
        DB::transaction(function () use ($joinRequest, $captain): void {
            /** @var TeamJoinRequest $lockedRequest */
            $lockedRequest = TeamJoinRequest::query()
                ->whereKey($joinRequest->id)
                ->with('user')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== TeamJoinRequestStatus::Pending) {
                throw new DomainException(__('ecocity.errors.request_not_pending'));
            }

            /** @var Team $team */
            $team = Team::query()->whereKey($lockedRequest->team_id)->lockForUpdate()->firstOrFail();
            $applicant = $lockedRequest->user;

            if ($applicant === null || $applicant->is_blocked) {
                throw new DomainException('Нельзя одобрить заявку заблокированного пользователя.');
            }

            $this->addUserToLockedTeam($team, $applicant, $lockedRequest->id);

            $lockedRequest->status = TeamJoinRequestStatus::Approved;
            $lockedRequest->reviewed_by = $captain->id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            $applicant->notify(new EcoCityNotification(
                title: 'Заявка в команду одобрена',
                message: 'Ваша заявка на вступление в команду «'.$team->name.'» одобрена.',
                url: '/teams/'.$team->id,
            ));

            $this->auditService->log(
                action: 'team.join_request_approved',
                actor: $captain,
                subject: $team,
                newValues: ['user_id' => $applicant->id, 'request_id' => $lockedRequest->id],
            );
        });
    }

    public function rejectJoinRequest(TeamJoinRequest $joinRequest, User $captain, ?string $comment = null): void
    {
        DB::transaction(function () use ($joinRequest, $captain, $comment): void {
            /** @var TeamJoinRequest $lockedRequest */
            $lockedRequest = TeamJoinRequest::query()
                ->whereKey($joinRequest->id)
                ->with(['user', 'team'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== TeamJoinRequestStatus::Pending) {
                throw new DomainException(__('ecocity.errors.request_not_pending'));
            }

            $lockedRequest->status = TeamJoinRequestStatus::Rejected;
            $lockedRequest->comment = filled($comment) ? trim((string) $comment) : $lockedRequest->comment;
            $lockedRequest->reviewed_by = $captain->id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            $reasonPart = filled($comment) ? ' Комментарий: '.trim((string) $comment) : '';
            $lockedRequest->user?->notify(new EcoCityNotification(
                title: 'Заявка в команду отклонена',
                message: 'Ваша заявка в команду «'.($lockedRequest->team?->name ?? '').'» отклонена.'.$reasonPart,
                url: '/teams',
            ));

            $this->auditService->log(
                action: 'team.join_request_rejected',
                actor: $captain,
                subject: $lockedRequest,
                oldValues: ['status' => TeamJoinRequestStatus::Pending->value],
                newValues: ['status' => TeamJoinRequestStatus::Rejected->value, 'comment' => $lockedRequest->comment],
            );
        });
    }

    /**
     * Добавление пользователя в команду внутри уже открытой транзакции (используется и приглашениями).
     */
    public function addUserToLockedTeam(Team $team, User $user, ?int $approvedRequestId = null): TeamMembership
    {
        if ($user->isAdmin()) {
            throw new DomainException(__('ecocity.errors.admin_cannot_join_team'), statusCode: 403);
        }

        if ($team->isDisbanded()) {
            throw new DomainException('Команда расформирована.');
        }

        $existingMembership = TeamMembership::query()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->with('team')
            ->lockForUpdate()
            ->first();

        if ($existingMembership !== null && $existingMembership->team !== null) {
            throw new DomainException(
                __('ecocity.messages.already_in_team', ['team' => $existingMembership->team->name])
            );
        }

        $maxSize = (int) config('ecocity.max_team_size', 10);
        $currentCount = TeamMembership::query()
            ->where('team_id', $team->id)
            ->whereNull('left_at')
            ->count();

        if ($currentCount >= $maxSize) {
            throw new DomainException(
                __('ecocity.messages.team_full', ['team' => $team->name, 'max' => $maxSize])
            );
        }

        // Раздел 8.4: проверки всех действующих регистраций команды в одной транзакции
        $activeRegs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->orderBy('event_id')
            ->lockForUpdate()
            ->get();

        $eventIds = $activeRegs->pluck('event_id')->unique()->sort()->values()->all();
        $lockedEvents = empty($eventIds)
            ? collect()
            : Event::query()->whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event === null) {
                continue;
            }

            if ($event->status === EventStatus::RegistrationClosed && $reg->status === RegistrationStatus::Confirmed) {
                throw new DomainException(
                    __('ecocity.messages.roster_registration_closed', ['event' => $event->title])
                );
            }

            if ($event->status === EventStatus::RegistrationOpen && $reg->status === RegistrationStatus::Confirmed) {
                $occupied = (int) EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed->value)
                    ->sum('participants_count');

                $available = max(0, $event->max_participants - $occupied);
                if ($available < 1) {
                    throw new DomainException(
                        __('ecocity.messages.roster_limit_exceeded', [
                            'event' => $event->title,
                            'available' => $available,
                            'required' => 1,
                        ])
                    );
                }
            }
        }

        $membership = TeamMembership::query()->create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'is_captain' => false,
            'joined_at' => now(),
        ]);

        $newCount = $currentCount + 1;

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event === null || $event->status !== EventStatus::RegistrationOpen) {
                continue;
            }

            if ($reg->status === RegistrationStatus::Confirmed) {
                EventRegistrationParticipant::query()->create([
                    'event_registration_id' => $reg->id,
                    'user_id' => $user->id,
                ]);
                $reg->participants_count = $newCount;
                $reg->save();
            } elseif ($reg->status === RegistrationStatus::Waitlisted) {
                $reg->participants_count = $newCount;
                $reg->save();
            }
        }

        $this->cancelOtherPendingRequests($user, $approvedRequestId);

        return $membership;
    }

    public function kickMember(Team $team, User $actor, User $targetUser, bool $byAdmin = false): void
    {
        if (! $byAdmin && $actor->id === $targetUser->id) {
            throw new DomainException(__('ecocity.errors.cannot_kick_self'));
        }

        DB::transaction(function () use ($team, $actor, $targetUser, $byAdmin): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $membership = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->where('user_id', $targetUser->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if ($membership === null) {
                throw new DomainException(__('ecocity.errors.target_not_in_team'));
            }

            if ($membership->is_captain) {
                throw new DomainException(__('ecocity.messages.captain_cannot_leave'));
            }

            $reason = $byAdmin ? MembershipLeaveReason::KickedByAdmin : MembershipLeaveReason::KickedByCaptain;
            $this->removeNonSoleMemberFromLockedTeam($lockedTeam, $membership, $reason);

            $targetUser->notify(new EcoCityNotification(
                title: 'Вы исключены из команды',
                message: 'Вы были исключены из команды «'.$lockedTeam->name.'».',
                url: '/teams',
            ));

            $this->auditService->log(
                action: $byAdmin ? 'team.member_kicked_by_admin' : 'team.member_kicked',
                actor: $actor,
                subject: $lockedTeam,
                newValues: ['user_id' => $targetUser->id, 'reason' => $reason->value],
            );
        });
    }

    /**
     * @return bool true если команда была расформирована
     */
    public function leaveTeam(Team $team, User $user): bool
    {
        return DB::transaction(function () use ($team, $user): bool {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $membership = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->where('user_id', $user->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if ($membership === null) {
                throw new DomainException('Вы не состоите в этой команде.');
            }

            $activeCount = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->count();

            if ($membership->is_captain && $activeCount > 1) {
                throw new DomainException(__('ecocity.messages.captain_cannot_leave'));
            }

            if ($membership->is_captain && $activeCount === 1) {
                $this->disbandLockedTeam($lockedTeam, $membership, $user);

                return true;
            }

            $this->removeNonSoleMemberFromLockedTeam($lockedTeam, $membership, MembershipLeaveReason::LeftSelf);

            $this->auditService->log(
                action: 'team.member_left',
                actor: $user,
                subject: $lockedTeam,
                newValues: ['user_id' => $user->id],
            );

            return false;
        });
    }

    public function transferCaptaincy(Team $team, User $captain, User $newCaptain, string $currentPassword): void
    {
        if (! Hash::check($currentPassword, $captain->password)) {
            throw new DomainException(__('ecocity.errors.wrong_current_password'), field: 'current_password');
        }

        if ($captain->id === $newCaptain->id) {
            throw new DomainException('Вы уже являетесь капитаном этой команды.');
        }

        DB::transaction(function () use ($team, $captain, $newCaptain): void {
            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $oldCap = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->where('user_id', $captain->id)
                ->whereNull('left_at')
                ->where('is_captain', true)
                ->lockForUpdate()
                ->first();

            if ($oldCap === null) {
                throw new DomainException(__('ecocity.errors.not_captain'), statusCode: 403);
            }

            $newCap = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->where('user_id', $newCaptain->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if ($newCap === null) {
                throw new DomainException(__('ecocity.errors.target_not_in_team'));
            }

            // Сначала снимаем флаг у прежнего капитана, чтобы не нарушить уникальный индекс БД
            $oldCap->is_captain = false;
            $oldCap->save();

            $newCap->is_captain = true;
            $newCap->save();

            $members = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->with('user')
                ->get();

            foreach ($members as $member) {
                $member->user?->notify(new EcoCityNotification(
                    title: 'Права капитана переданы',
                    message: 'Новым капитаном команды «'.$lockedTeam->name.'» стал(а) '.$newCaptain->name.'.',
                    url: '/teams/'.$lockedTeam->id,
                ));
            }

            $this->auditService->log(
                action: 'team.captain_transferred',
                actor: $captain,
                subject: $lockedTeam,
                oldValues: ['captain_id' => $captain->id],
                newValues: ['captain_id' => $newCaptain->id],
            );
        });
    }

    private function removeNonSoleMemberFromLockedTeam(
        Team $team,
        TeamMembership $membership,
        MembershipLeaveReason $reason,
    ): void {
        $activeRegs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->orderBy('event_id')
            ->lockForUpdate()
            ->get();

        $eventIds = $activeRegs->pluck('event_id')->unique()->sort()->values()->all();
        $lockedEvents = empty($eventIds)
            ? collect()
            : Event::query()->whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $currentCount = TeamMembership::query()
            ->where('team_id', $team->id)
            ->whereNull('left_at')
            ->count();
        $newCount = $currentCount - 1;
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event === null) {
                continue;
            }

            if ($event->status === EventStatus::RegistrationClosed && $reg->status === RegistrationStatus::Confirmed) {
                throw new DomainException(
                    __('ecocity.messages.roster_registration_closed', ['event' => $event->title])
                );
            }

            if ($event->status === EventStatus::RegistrationOpen
                && $reg->status === RegistrationStatus::Confirmed
                && $newCount < $minTeamSize) {
                throw new DomainException(
                    __('ecocity.errors.min_team_size_active_registration', ['min' => $minTeamSize])
                );
            }
        }

        $membership->left_at = now();
        $membership->leave_reason = $reason;
        $membership->save();

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event === null || $event->status !== EventStatus::RegistrationOpen) {
                continue;
            }

            if ($reg->status === RegistrationStatus::Confirmed) {
                EventRegistrationParticipant::query()
                    ->where('event_registration_id', $reg->id)
                    ->where('user_id', $membership->user_id)
                    ->delete();
                $reg->participants_count = $newCount;
                $reg->save();

                $this->waitlistService->processLockedEvent($event);
            } elseif ($reg->status === RegistrationStatus::Waitlisted) {
                $reg->participants_count = $newCount;
                $reg->save();

                $this->waitlistService->processLockedEvent($event);
            }
        }
    }

    private function disbandLockedTeam(Team $team, TeamMembership $soleMembership, User $actor): void
    {
        $activeRegs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->orderBy('event_id')
            ->lockForUpdate()
            ->get();

        $eventIds = $activeRegs->pluck('event_id')->unique()->sort()->values()->all();
        $lockedEvents = empty($eventIds)
            ? collect()
            : Event::query()->whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event !== null && $event->status === EventStatus::RegistrationClosed && $reg->status === RegistrationStatus::Confirmed) {
                throw new DomainException(
                    __('ecocity.messages.roster_registration_closed', ['event' => $event->title])
                );
            }
        }

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event !== null && $event->status === EventStatus::RegistrationOpen) {
                $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
                $reg->status = RegistrationStatus::CancelledByTeam;
                $reg->cancelled_at = now();
                $reg->save();

                EventRegistrationParticipant::query()
                    ->where('event_registration_id', $reg->id)
                    ->delete();

                if ($wasConfirmed) {
                    $this->waitlistService->processLockedEvent($event);
                }
            }
        }

        $soleMembership->left_at = now();
        $soleMembership->leave_reason = MembershipLeaveReason::TeamDisbanded;
        $soleMembership->save();

        $team->disbanded_at = now();
        $team->save();

        $pendingRequests = TeamJoinRequest::query()
            ->where('team_id', $team->id)
            ->where('status', TeamJoinRequestStatus::Pending->value)
            ->with('user')
            ->get();

        foreach ($pendingRequests as $req) {
            $req->status = TeamJoinRequestStatus::Cancelled;
            $req->reviewed_at = now();
            $req->save();

            $req->user?->notify(new EcoCityNotification(
                title: 'Заявка аннулирована',
                message: 'Ваша заявка в команду «'.$team->name.'» аннулирована в связи с расформированием команды.',
                url: '/teams',
            ));
        }

        TeamInvitation::query()
            ->where('team_id', $team->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $this->auditService->log(
            action: 'team.disbanded',
            actor: $actor,
            subject: $team,
            newValues: ['disbanded_at' => $team->disbanded_at?->toIso8601String()],
        );
    }

    private function cancelOtherPendingRequests(User $user, ?int $exceptRequestId): void
    {
        $query = TeamJoinRequest::query()
            ->where('user_id', $user->id)
            ->where('status', TeamJoinRequestStatus::Pending->value)
            ->with('team');

        if ($exceptRequestId !== null) {
            $query->where('id', '!=', $exceptRequestId);
        }

        $others = $query->get();

        foreach ($others as $req) {
            $req->status = TeamJoinRequestStatus::Cancelled;
            $req->reviewed_at = now();
            $req->save();

            $user->notify(new EcoCityNotification(
                title: 'Заявка аннулирована',
                message: 'Ваша заявка в команду «'.($req->team?->name ?? '').'» автоматически аннулирована после вступления в команду.',
                url: '/teams',
            ));
        }
    }
}
