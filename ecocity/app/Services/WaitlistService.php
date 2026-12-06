<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\TeamMembership;
use App\Notifications\EcoCityNotification;

class WaitlistService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * Обрабатывает лист ожидания мероприятия в порядке FIFO внутри текущей транзакции.
     * Предполагается, что запись мероприятия уже заблокирована (SELECT ... FOR UPDATE).
     */
    public function processLockedEvent(Event $event): int
    {
        if ($event->status !== EventStatus::RegistrationOpen) {
            return 0;
        }

        if (now()->gt($event->registration_ends_at)) {
            return 0;
        }

        $occupied = (int) EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->sum('participants_count');

        $waitlisted = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->with('team')
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $minTeamSize = (int) config('ecocity.min_team_size', 2);
        $promoted = 0;

        foreach ($waitlisted as $registration) {
            $team = $registration->team;
            if ($team === null || $team->isDisbanded()) {
                continue;
            }

            $activeMembers = TeamMembership::query()
                ->where('team_id', $team->id)
                ->whereNull('left_at')
                ->with('user')
                ->get();

            $teamSize = $activeMembers->count();
            if ($teamSize < $minTeamSize) {
                continue;
            }

            $available = max(0, $event->max_participants - $occupied);
            if ($teamSize > $available) {
                // Не помещается — сохраняет свою позицию, переходим к следующей команде
                continue;
            }

            if ($this->hasTimeOverlap($team->id, $event)) {
                continue;
            }

            $registration->status = RegistrationStatus::Confirmed;
            $registration->participants_count = $teamSize;
            $registration->confirmed_at = now();
            $registration->save();

            EventRegistrationParticipant::query()
                ->where('event_registration_id', $registration->id)
                ->delete();

            foreach ($activeMembers as $membership) {
                EventRegistrationParticipant::query()->create([
                    'event_registration_id' => $registration->id,
                    'user_id' => $membership->user_id,
                ]);
            }

            $occupied += $teamSize;
            $promoted++;

            foreach ($activeMembers as $membership) {
                $membership->user?->notify(new EcoCityNotification(
                    title: 'Регистрация команды подтверждена',
                    message: 'Команда «'.$team->name.'» переведена из листа ожидания и подтверждена на мероприятие «'.$event->title.'».',
                    url: '/events/'.$event->id,
                ));
            }

            $this->auditService->log(
                action: 'registration.promoted_from_waitlist',
                subject: $registration,
                oldValues: ['status' => RegistrationStatus::Waitlisted->value],
                newValues: [
                    'status' => RegistrationStatus::Confirmed->value,
                    'event_id' => $event->id,
                    'team_id' => $team->id,
                    'participants_count' => $teamSize,
                ],
                isSystem: true,
            );
        }

        return $promoted;
    }

    public function hasTimeOverlap(int $teamId, Event $targetEvent, ?int $excludeRegistrationId = null): bool
    {
        $query = EventRegistration::query()
            ->where('team_id', $teamId)
            ->where('event_id', '!=', $targetEvent->id)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->whereHas('event', function ($q) use ($targetEvent): void {
                $q->whereIn('status', [
                    EventStatus::RegistrationOpen->value,
                    EventStatus::RegistrationClosed->value,
                ])
                    ->where('starts_at', '<', $targetEvent->ends_at)
                    ->where('ends_at', '>', $targetEvent->starts_at);
            });

        if ($excludeRegistrationId !== null) {
            $query->where('id', '!=', $excludeRegistrationId);
        }

        return $query->exists();
    }
}
