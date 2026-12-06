<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventRegistration extends Model
{
    /**
     * Поле status изменяется только через сервисы.
     *
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'team_id',
        'registered_by',
        'participants_count',
        'waitlisted_at',
        'confirmed_at',
        'cancelled_at',
        'exclusion_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'participants_count' => 'integer',
            'waitlisted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EventRegistrationParticipant::class);
    }
}
