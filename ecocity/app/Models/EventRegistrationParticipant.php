<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistrationParticipant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_registration_id',
        'user_id',
        'attended',
        'attendance_marked_at',
        'attendance_marked_by',
    ];

    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'attendance_marked_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_marked_by');
    }
}
