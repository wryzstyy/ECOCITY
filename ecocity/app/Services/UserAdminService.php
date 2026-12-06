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
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserAdminService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly WaitlistService $waitlistService,
    ) {}

    /**
     * @return Builder<User>
     */
    public function filteredQuery(Request $request): Builder
    {
        $query = User::query()->with(['activeMembership.team']);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $phoneDigits = PhoneNormalizer::normalizeSearchTerm($search);
            $query->where(function (Builder $q) use ($search, $phoneDigits): void {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');

                if ($phoneDigits !== null) {
                    $q->orWhere('phone', 'like', '%'.$phoneDigits.'%');
                }
            });
        }

        $teamFilter = (string) $request->query('team_status', '');
        if ($teamFilter === 'in_team') {
            $query->whereHas('activeMembership');
        } elseif ($teamFilter === 'without_team') {
            $query->whereDoesntHave('activeMembership');
        }

        $statusFilter = (string) $request->query('account_status', '');
        if ($statusFilter === 'active') {
            $query->where('is_blocked', false);
        } elseif ($statusFilter === 'blocked') {
            $query->where('is_blocked', true);
        }

        $sort = (string) $request->query('sort', 'created_at');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sort === 'name') {
            $query->orderBy('name', $dir)->orderBy('id', 'asc');
        } else {
            $query->orderBy('created_at', $dir)->orderBy('id', $dir);
        }

        return $query;
    }

    public function block(User $target, User $admin, string $reason): User
    {
        if ($target->isAdmin()) {
            throw new DomainException(__('ecocity.errors.cannot_block_admin'));
        }

        return DB::transaction(function () use ($target, $admin, $reason): User {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isAdmin()) {
                throw new DomainException(__('ecocity.errors.cannot_block_admin'));
            }

            if ($lockedUser->is_blocked) {
                return $lockedUser;
            }

            $membership = TeamMembership::query()
                ->where('user_id', $lockedUser->id)
                ->whereNull('left_at')
                ->lockForUpdate()
                ->first();

            if ($membership !== null) {
                $team = Team::query()->whereKey($membership->team_id)->lockForUpdate()->firstOrFail();
                $activeMembersCount = TeamMembership::query()
                    ->where('team_id', $team->id)
                    ->whereNull('left_at')
                    ->count();

                if ($membership->is_captain && $activeMembersCount > 1) {
                    throw new DomainException(__('ecocity.messages.captain_cannot_leave'));
                }

                $this->applyTeamRemovalOnBlock($team, $membership, $activeMembersCount === 1);
            }

            $lockedUser->is_blocked = true;
            $lockedUser->blocked_reason = trim($reason);
            $lockedUser->blocked_at = now();
            $lockedUser->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $lockedUser->id)
                    ->delete();
            }

            $this->auditService->log(
                action: 'user.blocked',
                actor: $admin,
                subject: $lockedUser,
                oldValues: ['is_blocked' => false],
                newValues: ['is_blocked' => true, 'blocked_reason' => $lockedUser->blocked_reason],
            );

            return $lockedUser;
        });
    }

    public function unblock(User $target, User $admin): User
    {
        return DB::transaction(function () use ($target, $admin): User {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            $oldReason = $lockedUser->blocked_reason;
            $lockedUser->is_blocked = false;
            $lockedUser->blocked_reason = null;
            $lockedUser->blocked_at = null;
            $lockedUser->save();

            $this->auditService->log(
                action: 'user.unblocked',
                actor: $admin,
                subject: $lockedUser,
                oldValues: ['is_blocked' => true, 'blocked_reason' => $oldReason],
                newValues: ['is_blocked' => false],
            );

            return $lockedUser;
        });
    }

    private function applyTeamRemovalOnBlock(Team $team, TeamMembership $membership, bool $isSoleMember): void
    {
        $activeRegs = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', [RegistrationStatus::Confirmed->value, RegistrationStatus::Waitlisted->value])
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
        }

        if ($isSoleMember) {
            foreach ($activeRegs as $reg) {
                /** @var Event|null $event */
                $event = $lockedEvents->get($reg->event_id);
                if ($event !== null && $event->status === EventStatus::RegistrationOpen) {
                    $wasConfirmed = $reg->status === RegistrationStatus::Confirmed;
                    $reg->status = RegistrationStatus::CancelledByTeam;
                    $reg->cancelled_at = now();
                    $reg->save();
                    EventRegistrationParticipant::query()->where('event_registration_id', $reg->id)->delete();

                    if ($wasConfirmed) {
                        $this->waitlistService->processLockedEvent($event);
                    }
                }
            }

            $membership->left_at = now();
            $membership->leave_reason = MembershipLeaveReason::Blocked;
            $membership->save();

            $team->disbanded_at = now();
            $team->save();

            TeamJoinRequest::query()
                ->where('team_id', $team->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->update([
                    'status' => TeamJoinRequestStatus::Cancelled->value,
                    'reviewed_at' => now(),
                ]);

            TeamInvitation::query()
                ->where('team_id', $team->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return;
        }

        $newCount = TeamMembership::query()
            ->where('team_id', $team->id)
            ->whereNull('left_at')
            ->count() - 1;

        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        foreach ($activeRegs as $reg) {
            /** @var Event|null $event */
            $event = $lockedEvents->get($reg->event_id);
            if ($event !== null
                && $event->status === EventStatus::RegistrationOpen
                && $reg->status === RegistrationStatus::Confirmed
                && $newCount < $minTeamSize) {
                throw new DomainException(
                    __('ecocity.errors.min_team_size_active_registration', ['min' => $minTeamSize])
                );
            }
        }

        $membership->left_at = now();
        $membership->leave_reason = MembershipLeaveReason::Blocked;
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
}
