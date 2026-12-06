<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    /**
     * Поле status изменяется только через EventStatusService, а не массовым присваиванием.
     *
     * @var list<string>
     */
    protected $fillable = [
        'direction_id',
        'created_by',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'address',
        'max_participants',
        'registration_starts_at',
        'registration_ends_at',
        'image_thumb',
        'image_full',
        'cancel_reason',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'max_participants' => 'integer',
            'version' => 'integer',
            'status' => EventStatus::class,
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Confirmed->value);
    }

    public function waitlistedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')
            ->orderBy('id');
    }

    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ]);
    }

    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) ($this->attributes['occupied_seats'] ?? 0);
        }

        if ($this->relationLoaded('confirmedRegistrations')) {
            return (int) $this->confirmedRegistrations->sum('participants_count');
        }

        return (int) $this->confirmedRegistrations()->sum('participants_count');
    }

    public function freeSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    public function thumbUrl(): string
    {
        if ($this->image_thumb && Storage::disk('public')->exists($this->image_thumb)) {
            return asset('storage/'.$this->image_thumb);
        }

        return asset($this->direction?->placeholder_image ?? 'images/event-park.jpg');
    }

    public function fullImageUrl(): string
    {
        if ($this->image_full && Storage::disk('public')->exists($this->image_full)) {
            return asset('storage/'.$this->image_full);
        }

        return asset($this->direction?->placeholder_image ?? 'images/event-park.jpg');
    }

    public function metaDescription(): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->description)) ?? '');
        if (mb_strlen($plain, 'UTF-8') <= 160) {
            return $plain;
        }

        $slice = mb_substr($plain, 0, 159, 'UTF-8');
        $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > 80) {
            $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
        }

        return rtrim($slice, " ,.;:!?-\t\n\r").'…';
    }

    public function shortDescription(int $limit = 200): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->description)) ?? '');
        if (mb_strlen($plain, 'UTF-8') <= $limit) {
            return $plain;
        }

        $slice = mb_substr($plain, 0, $limit - 1, 'UTF-8');
        $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace > (int) ($limit / 2)) {
            $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
        }

        return rtrim($slice, " ,.;:!?-\t\n\r").'…';
    }

    public function canEditAttendance(): bool
    {
        if ($this->status !== EventStatus::Completed) {
            return false;
        }

        $days = (int) config('ecocity.attendance_edit_days', 7);

        return now()->lte($this->ends_at->copy()->addDays($days));
    }

    public function isRegistrationPeriodActive(): bool
    {
        $now = now();

        return $this->status === EventStatus::RegistrationOpen
            && $now->gte($this->registration_starts_at)
            && $now->lte($this->registration_ends_at);
    }

    public function isRegistrationNotStartedYet(): bool
    {
        return $this->status === EventStatus::RegistrationOpen
            && now()->lt($this->registration_starts_at);
    }

    public function durationLabel(): string
    {
        $minutes = (int) $this->starts_at->diffInMinutes($this->ends_at);
        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        if ($rem === 0) {
            return $hours.' ч.';
        }

        return $hours.' ч. '.$rem.' мин.';
    }
}
