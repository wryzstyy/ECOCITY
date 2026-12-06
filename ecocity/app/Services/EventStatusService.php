<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusHistory;
use App\Models\TeamMembership;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class EventStatusService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly StatsService $statsService,
    ) {}

    public function changeStatus(
        Event $event,
        EventStatus $targetStatus,
        ?User $actor = null,
        ?string $comment = null,
        bool $isSystem = false,
    ): Event {
        $cancelRecipients = [];

        $updatedEvent = DB::transaction(function () use ($event, $targetStatus, $actor, $comment, $isSystem, &$cancelRecipients): Event {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($targetStatus)) {
                throw new DomainException(
                    __('ecocity.messages.invalid_status_transition', [
                        'from' => $from->label(),
                        'to' => $targetStatus->label(),
                    ])
                );
            }

            $cleanComment = filled($comment) ? trim((string) $comment) : null;

            if ($from === EventStatus::Draft && $targetStatus === EventStatus::RegistrationOpen) {
                if (now()->gte($locked->registration_ends_at)) {
                    throw new DomainException(__('ecocity.errors.registration_end_in_past'));
                }
            }

            if ($from === EventStatus::RegistrationOpen && $targetStatus === EventStatus::Draft) {
                if ($locked->registrations()->exists()) {
                    throw new DomainException(__('ecocity.errors.event_has_registrations_for_draft'));
                }
            }

            if ($from === EventStatus::RegistrationClosed && $targetStatus === EventStatus::RegistrationOpen) {
                if (now()->gte($locked->starts_at)) {
                    throw new DomainException(__('ecocity.errors.event_already_started'));
                }
                if (now()->gte($locked->registration_ends_at)) {
                    throw new DomainException(__('ecocity.errors.registration_end_in_past'));
                }
            }

            if ($from === EventStatus::RegistrationClosed && $targetStatus === EventStatus::Completed) {
                if (now()->lt($locked->ends_at)) {
                    throw new DomainException(__('ecocity.errors.event_not_finished_yet'));
                }
            }

            if ($targetStatus === EventStatus::Cancelled) {
                if ($cleanComment === null || mb_strlen($cleanComment, 'UTF-8') < 10) {
                    throw new DomainException('При отмене мероприятия необходимо указать причину (не менее 10 символов).', field: 'comment');
                }
            }

            // Побочные эффекты переходов
            if ($targetStatus === EventStatus::RegistrationClosed) {
                $waitlistedRegs = EventRegistration::query()
                    ->where('event_id', $locked->id)
                    ->where('status', RegistrationStatus::Waitlisted->value)
                    ->with('team.captainMembership.user')
                    ->lockForUpdate()
                    ->get();

                foreach ($waitlistedRegs as $reg) {
                    $reg->status = RegistrationStatus::WaitlistExpired;
                    $reg->cancelled_at = now();
                    $reg->save();

                    $captain = $reg->team?->captainMembership?->user;
                    $captain?->notify(new EcoCityNotification(
                        title: 'Лист ожидания истёк',
                        message: 'Регистрация на мероприятие «'.$locked->title.'» закрыта. Заявка команды «'.($reg->team?->name ?? '').'» в листе ожидания не была подтверждена.',
                        url: '/events/'.$locked->id,
                    ));
                }
            }

            if ($targetStatus === EventStatus::Cancelled) {
                $locked->cancel_reason = $cleanComment;

                $activeRegs = EventRegistration::query()
                    ->where('event_id', $locked->id)
                    ->whereIn('status', [
                        RegistrationStatus::Confirmed->value,
                        RegistrationStatus::Waitlisted->value,
                    ])
                    ->with(['participants.user'])
                    ->lockForUpdate()
                    ->get();

                $recipientMap = [];

                foreach ($activeRegs as $reg) {
                    $reg->status = RegistrationStatus::CancelledEvent;
                    $reg->cancelled_at = now();
                    $reg->exclusion_reason = $cleanComment;
                    $reg->save();

                    foreach ($reg->participants as $part) {
                        if ($part->user !== null) {
                            $recipientMap[$part->user->id] = $part->user;
                        }
                    }

                    $activeTeamMembers = TeamMembership::query()
                        ->where('team_id', $reg->team_id)
                        ->whereNull('left_at')
                        ->with('user')
                        ->get();

                    foreach ($activeTeamMembers as $member) {
                        if ($member->user !== null) {
                            $recipientMap[$member->user->id] = $member->user;
                        }
                    }
                }

                foreach ($recipientMap as $recipient) {
                    $recipient->notify(new EcoCityNotification(
                        title: 'Мероприятие отменено',
                        message: 'Мероприятие «'.$locked->title.'» отменено. Причина: '.$cleanComment,
                        url: '/events/'.$locked->id,
                    ));
                }

                $cancelRecipients = array_values($recipientMap);
            }

            $locked->status = $targetStatus;
            $locked->version++;
            $locked->save();

            EventStatusHistory::query()->create([
                'event_id' => $locked->id,
                'changed_by' => $isSystem ? null : $actor?->id,
                'is_system' => $isSystem,
                'from_status' => $from,
                'to_status' => $targetStatus,
                'comment' => $cleanComment,
                'created_at' => now(),
            ]);

            $this->auditService->log(
                action: 'event.status_changed',
                actor: $isSystem ? null : $actor,
                subject: $locked,
                oldValues: ['status' => $from->value],
                newValues: ['status' => $targetStatus->value, 'comment' => $cleanComment],
                isSystem: $isSystem,
            );

            return $locked;
        });

        $this->statsService->forget();

        if ($targetStatus === EventStatus::Cancelled && ! empty($cancelRecipients)) {
            $reason = (string) ($updatedEvent->cancel_reason ?? $comment ?? '');
            foreach ($cancelRecipients as $recipient) {
                Mail::to($recipient->email)->queue(new EventCancelledMail($updatedEvent, $recipient, $reason));
            }
        }

        return $updatedEvent;
    }
}
