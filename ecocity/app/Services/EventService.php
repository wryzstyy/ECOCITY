<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainException;
use App\Models\Event;
use App\Models\EventRegistrationParticipant;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class EventService
{
    public function __construct(
        private readonly EventImageService $imageService,
        private readonly WaitlistService $waitlistService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $image, User $admin): Event
    {
        $imagePaths = $image !== null ? $this->imageService->processAndStore($image) : null;

        return DB::transaction(function () use ($data, $imagePaths, $admin): Event {
            $event = new Event([
                'direction_id' => (int) $data['direction_id'],
                'created_by' => $admin->id,
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
                'starts_at' => DateTimeHelper::parseFromDisplay((string) $data['starts_at']),
                'ends_at' => DateTimeHelper::parseFromDisplay((string) $data['ends_at']),
                'address' => trim((string) $data['address']),
                'max_participants' => (int) $data['max_participants'],
                'registration_starts_at' => DateTimeHelper::parseFromDisplay((string) $data['registration_starts_at']),
                'registration_ends_at' => DateTimeHelper::parseFromDisplay((string) $data['registration_ends_at']),
                'image_thumb' => $imagePaths['thumb'] ?? null,
                'image_full' => $imagePaths['full'] ?? null,
                'version' => 1,
            ]);
            $event->status = EventStatus::Draft;
            $event->save();

            $this->auditService->log(
                action: 'event.created',
                actor: $admin,
                subject: $event,
                newValues: ['title' => $event->title, 'status' => $event->status->value],
            );

            return $event;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(
        Event $event,
        array $data,
        ?UploadedFile $image,
        bool $removeImage,
        User $admin,
    ): Event {
        $newImagePaths = $image !== null ? $this->imageService->processAndStore($image) : null;

        return DB::transaction(function () use ($event, $data, $newImagePaths, $removeImage, $admin): Event {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            $submittedVersion = (int) ($data['version'] ?? 0);
            if ($submittedVersion !== $locked->version) {
                throw new DomainException(__('ecocity.messages.optimistic_lock'));
            }

            $oldValues = [
                'title' => $locked->title,
                'starts_at' => $locked->starts_at?->toIso8601String(),
                'ends_at' => $locked->ends_at?->toIso8601String(),
                'address' => $locked->address,
                'max_participants' => $locked->max_participants,
                'registration_ends_at' => $locked->registration_ends_at?->toIso8601String(),
            ];

            $newStartsAt = DateTimeHelper::parseFromDisplay((string) $data['starts_at']);
            $newEndsAt = DateTimeHelper::parseFromDisplay((string) $data['ends_at']);
            $newRegStartsAt = DateTimeHelper::parseFromDisplay((string) $data['registration_starts_at']);
            $newRegEndsAt = DateTimeHelper::parseFromDisplay((string) $data['registration_ends_at']);
            $newMax = (int) $data['max_participants'];

            if ($locked->status->locksScheduleAndCapacity()) {
                $startsChanged = $newStartsAt !== null && ! $newStartsAt->equalTo($locked->starts_at);
                $endsChanged = $newEndsAt !== null && ! $newEndsAt->equalTo($locked->ends_at);
                $maxChanged = $newMax !== $locked->max_participants;

                if ($startsChanged || $endsChanged || $maxChanged) {
                    throw new DomainException(__('ecocity.errors.cannot_edit_locked_fields'));
                }
            }

            if (in_array($locked->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                $occupied = $locked->occupiedSeats();
                if ($newMax < $occupied) {
                    throw new DomainException(
                        __('ecocity.errors.cannot_reduce_limit', ['occupied' => $occupied]),
                        field: 'max_participants',
                    );
                }
            }

            $scheduleOrAddressChanged =
                ($newStartsAt !== null && ! $newStartsAt->equalTo($locked->starts_at))
                || ($newEndsAt !== null && ! $newEndsAt->equalTo($locked->ends_at))
                || trim((string) $data['address']) !== $locked->address;

            $limitIncreased = $newMax > $locked->max_participants;

            $locked->direction_id = (int) $data['direction_id'];
            $locked->title = trim((string) $data['title']);
            $locked->description = trim((string) $data['description']);
            $locked->address = trim((string) $data['address']);
            $locked->registration_starts_at = $newRegStartsAt ?? $locked->registration_starts_at;
            $locked->registration_ends_at = $newRegEndsAt ?? $locked->registration_ends_at;

            if (! $locked->status->locksScheduleAndCapacity()) {
                $locked->starts_at = $newStartsAt ?? $locked->starts_at;
                $locked->ends_at = $newEndsAt ?? $locked->ends_at;
                $locked->max_participants = $newMax;
            }

            if ($newImagePaths !== null) {
                $this->imageService->deleteForEvent($locked);
                $locked->image_thumb = $newImagePaths['thumb'];
                $locked->image_full = $newImagePaths['full'];
            } elseif ($removeImage) {
                $this->imageService->deleteForEvent($locked);
                $locked->image_thumb = null;
                $locked->image_full = null;
            }

            $locked->version++;
            $locked->save();

            if ($scheduleOrAddressChanged) {
                $participants = EventRegistrationParticipant::query()
                    ->whereHas('registration', function ($q) use ($locked): void {
                        $q->where('event_id', $locked->id)
                            ->where('status', RegistrationStatus::Confirmed->value);
                    })
                    ->with('user')
                    ->get();

                $notified = [];
                foreach ($participants as $part) {
                    if ($part->user !== null && ! isset($notified[$part->user->id])) {
                        $notified[$part->user->id] = true;
                        $part->user->notify(new EcoCityNotification(
                            title: 'Изменены детали мероприятия',
                            message: 'У мероприятия «'.$locked->title.'» изменились дата, время или адрес проведения ('.DateTimeHelper::format($locked->starts_at).', '.$locked->address.').',
                            url: '/events/'.$locked->id,
                        ));
                    }
                }
            }

            if ($locked->status === EventStatus::RegistrationOpen && $limitIncreased) {
                $this->waitlistService->processLockedEvent($locked);
            }

            $this->auditService->log(
                action: 'event.updated',
                actor: $admin,
                subject: $locked,
                oldValues: $oldValues,
                newValues: [
                    'title' => $locked->title,
                    'starts_at' => $locked->starts_at?->toIso8601String(),
                    'ends_at' => $locked->ends_at?->toIso8601String(),
                    'address' => $locked->address,
                    'max_participants' => $locked->max_participants,
                    'registration_ends_at' => $locked->registration_ends_at?->toIso8601String(),
                ],
            );

            return $locked;
        });
    }

    public function delete(Event $event, User $admin): void
    {
        if ($event->status !== EventStatus::Draft) {
            throw new DomainException(__('ecocity.errors.can_delete_only_draft'));
        }

        DB::transaction(function () use ($event, $admin): void {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== EventStatus::Draft) {
                throw new DomainException(__('ecocity.errors.can_delete_only_draft'));
            }

            $title = $locked->title;
            $id = $locked->id;

            $this->imageService->deleteForEvent($locked);
            $locked->delete();

            $this->auditService->log(
                action: 'event.deleted',
                actor: $admin,
                subject: 'Event',
                subjectId: $id,
                oldValues: ['title' => $title, 'status' => EventStatus::Draft->value],
            );
        });
    }
}
