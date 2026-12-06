<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\DB;

class EventRegistrationService
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
        private readonly AuditService $auditService,
        private readonly StatsService $statsService,
    ) {}

    public function registerTeam(
        Event $event,
        Team $team,
        User $captain,
        bool $allowWaitlist = false,
    ): EventRegistration {
        return DB::transaction(function () use ($event, $team, $captain, $allowWaitlist): EventRegistration {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            /** @var Team $lockedTeam */
            $lockedTeam = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($lockedTeam->isDisbanded()) {
                throw new DomainException('Расформированная команда не может регистрироваться на мероприятия.');
            }

            if ($lockedEvent->status !== EventStatus::RegistrationOpen) {
                throw new DomainException(
                    __('ecocity.messages.registration_closed', ['event' => $lockedEvent->title])
                );
            }

            $now = now();
            if ($now->lt($lockedEvent->registration_starts_at)) {
                throw new DomainException(
                    __('ecocity.messages.registration_not_started', [
                        'event' => $lockedEvent->title,
                        'datetime' => DateTimeHelper::format($lockedEvent->registration_starts_at),
                    ])
                );
            }

            if ($now->gt($lockedEvent->registration_ends_at)) {
                throw new DomainException(
                    __('ecocity.messages.registration_closed', ['event' => $lockedEvent->title])
                );
            }

            $existingActive = EventRegistration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('team_id', $lockedTeam->id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->exists();

            if ($existingActive) {
                throw new DomainException(
                    __('ecocity.messages.already_registered', ['team' => $lockedTeam->name])
                );
            }

            $activeMembers = TeamMembership::query()
                ->where('team_id', $lockedTeam->id)
                ->whereNull('left_at')
                ->with('user')
                ->get();

            $teamSize = $activeMembers->count();
            $minTeamSize = (int) config('ecocity.min_team_size', 2);

            if ($teamSize < $minTeamSize) {
                throw new DomainException(
                    __('ecocity.messages.team_too_small', ['min' => $minTeamSize])
                );
            }

            $overlappingReg = EventRegistration::query()
                ->where('team_id', $lockedTeam->id)
                ->where('event_id', '!=', $lockedEvent->id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->whereHas('event', function ($q) use ($lockedEvent): void {
                    $q->whereIn('status', [
                        EventStatus::RegistrationOpen->value,
                        EventStatus::RegistrationClosed->value,
                    ])
                        ->where('starts_at', '<', $lockedEvent->ends_at)
                        ->where('ends_at', '>', $lockedEvent->starts_at);
                })
                ->with('event')
                ->first();

            if ($overlappingReg !== null && $overlappingReg->event !== null) {
                throw new DomainException(
                    __('ecocity.messages.time_overlap', [
                        'team' => $lockedTeam->name,
                        'event' => $overlappingReg->event->title,
                    ])
                );
            }

            $occupied = (int) EventRegistration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('status', RegistrationStatus::Confirmed->value)
                ->sum('participants_count');

            $available = max(0, $lockedEvent->max_participants - $occupied);

            if ($teamSize <= $available) {
                $registration = new EventRegistration([
                    'event_id' => $lockedEvent->id,
                    'team_id' => $lockedTeam->id,
                    'registered_by' => $captain->id,
                    'participants_count' => $teamSize,
                    'confirmed_at' => $now,
                ]);
                $registration->status = RegistrationStatus::Confirmed;
                $registration->save();

                foreach ($activeMembers as $membership) {
                    EventRegistrationParticipant::query()->create([
                        'event_registration_id' => $registration->id,
                        'user_id' => $membership->user_id,
                    ]);
                }

                foreach ($activeMembers as $membership) {
                    $membership->user?->notify(new EcoCityNotification(
                        title: 'Регистрация команды подтверждена',
                        message: 'Команда «'.$lockedTeam->name.'» зарегистрирована на мероприятие «'.$lockedEvent->title.'».',
                        url: '/events/'.$lockedEvent->id,
                    ));
                }

                $this->auditService->log(
                    action: 'registration.confirmed',
                    actor: $captain,
                    subject: $registration,
                    newValues: [
                        'event_id' => $lockedEvent->id,
                        'team_id' => $lockedTeam->id,
                        'participants_count' => $teamSize,
                    ],
                );

                return $registration;
            }

            if (! $allowWaitlist) {
                throw new DomainException(
                    __('ecocity.messages.not_enough_seats', [
                        'required' => $teamSize,
                        'available' => $available,
                    ])
                );
            }

            $registration = new EventRegistration([
                'event_id' => $lockedEvent->id,
                'team_id' => $lockedTeam->id,
                'registered_by' => $captain->id,
                'participants_count' => $teamSize,
                'waitlisted_at' => $now,
            ]);
            $registration->status = RegistrationStatus::Waitlisted;
            $registration->save();

            $this->auditService->log(
                action: 'registration.waitlisted',
                actor: $captain,
                subject: $registration,
                newValues: [
                    'event_id' => $lockedEvent->id,
                    'team_id' => $lockedTeam->id,
                    'participants_count' => $teamSize,
                ],
            );

            return $registration;
        });
    }

    public function cancelByTeam(Event $event, Team $team, User $captain): void
    {
        DB::transaction(function () use ($event, $team, $captain): void {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status !== EventStatus::RegistrationOpen) {
                throw new DomainException(__('ecocity.errors.cannot_cancel_closed_registration'));
            }

            /** @var EventRegistration|null $registration */
            $registration = EventRegistration::query()
                ->where('event_id', $lockedEvent->id)
                ->where('team_id', $team->id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->lockForUpdate()
                ->first();

            if ($registration === null) {
                throw new DomainException('Действующая регистрация команды на это мероприятие не найдена.');
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $oldStatus = $registration->status->value;

            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->cancelled_at = now();
            $registration->save();

            if ($wasConfirmed) {
                EventRegistrationParticipant::query()
                    ->where('event_registration_id', $registration->id)
                    ->delete();
            }

            $this->auditService->log(
                action: 'registration.cancelled_by_team',
                actor: $captain,
                subject: $registration,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => RegistrationStatus::CancelledByTeam->value],
            );

            if ($wasConfirmed) {
                $this->waitlistService->processLockedEvent($lockedEvent);
            }
        });
    }

    public function excludeByAdmin(Event $event, EventRegistration $registration, User $admin, string $reason): void
    {
        DB::transaction(function () use ($event, $registration, $admin, $reason): void {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedEvent->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                throw new DomainException('В текущем статусе мероприятия исключать команды нельзя.');
            }

            /** @var EventRegistration $lockedReg */
            $lockedReg = EventRegistration::query()
                ->whereKey($registration->id)
                ->where('event_id', $lockedEvent->id)
                ->with(['team', 'participants.user'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedReg->status->isActive()) {
                throw new DomainException('Эта регистрация уже не активна.');
            }

            $wasConfirmed = $lockedReg->status === RegistrationStatus::Confirmed;
            $oldStatus = $lockedReg->status->value;
            $cleanReason = trim($reason);

            $recipients = [];
            foreach ($lockedReg->participants as $part) {
                if ($part->user !== null) {
                    $recipients[$part->user->id] = $part->user;
                }
            }

            $activeTeamMembers = TeamMembership::query()
                ->where('team_id', $lockedReg->team_id)
                ->whereNull('left_at')
                ->with('user')
                ->get();

            foreach ($activeTeamMembers as $m) {
                if ($m->user !== null) {
                    $recipients[$m->user->id] = $m->user;
                }
            }

            $lockedReg->status = RegistrationStatus::ExcludedByAdmin;
            $lockedReg->cancelled_at = now();
            $lockedReg->exclusion_reason = $cleanReason;
            $lockedReg->save();

            if ($wasConfirmed && $lockedEvent->status === EventStatus::RegistrationOpen) {
                EventRegistrationParticipant::query()
                    ->where('event_registration_id', $lockedReg->id)
                    ->delete();
            }

            foreach ($recipients as $user) {
                $user->notify(new EcoCityNotification(
                    title: 'Команда исключена из мероприятия',
                    message: 'Команда «'.($lockedReg->team?->name ?? '').'» исключена из мероприятия «'.$lockedEvent->title.'». Причина: '.$cleanReason,
                    url: '/events/'.$lockedEvent->id,
                ));
            }

            $this->auditService->log(
                action: 'registration.excluded_by_admin',
                actor: $admin,
                subject: $lockedReg,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => RegistrationStatus::ExcludedByAdmin->value,
                    'exclusion_reason' => $cleanReason,
                ],
            );

            if ($wasConfirmed && $lockedEvent->status === EventStatus::RegistrationOpen) {
                $this->waitlistService->processLockedEvent($lockedEvent);
            }
        });
    }

    /**
     * @param  list<int>  $attendedParticipantIds
     */
    public function saveAttendance(Event $event, array $attendedParticipantIds, User $admin): void
    {
        if ($event->status !== EventStatus::Completed) {
            throw new DomainException('Отмечать присутствие можно только для завершённых мероприятий.');
        }

        if (! $event->canEditAttendance()) {
            throw new DomainException(
                __('ecocity.errors.attendance_window_closed', ['days' => (int) config('ecocity.attendance_edit_days', 7)])
            );
        }

        DB::transaction(function () use ($event, $attendedParticipantIds, $admin): void {
            $participants = EventRegistrationParticipant::query()
                ->whereHas('registration', function ($q) use ($event): void {
                    $q->where('event_id', $event->id)
                        ->where('status', RegistrationStatus::Confirmed->value);
                })
                ->lockForUpdate()
                ->get();

            $attendedSet = array_flip(array_map('intval', $attendedParticipantIds));
            $now = now();
            $presentCount = 0;

            foreach ($participants as $part) {
                $isPresent = isset($attendedSet[$part->id]);
                if ($isPresent) {
                    $presentCount++;
                }

                $part->attended = $isPresent;
                $part->attendance_marked_at = $now;
                $part->attendance_marked_by = $admin->id;
                $part->save();
            }

            $this->auditService->log(
                action: 'event.attendance_saved',
                actor: $admin,
                subject: $event,
                newValues: [
                    'total_participants' => $participants->count(),
                    'present_count' => $presentCount,
                ],
            );
        });

        $this->statsService->forget();
    }
}
