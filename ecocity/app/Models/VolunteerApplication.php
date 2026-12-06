<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    /**
     * Поле status изменяется только через сервис рассмотрения заявок.
     *
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'direction_id',
        'preferred_times',
        'comment',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'created_user_id',
    ];

    protected function casts(): array
    {
        return [
            'participation_format' => ParticipationFormat::class,
            'status' => VolunteerApplicationStatus::class,
            'preferred_times' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }

    public function formattedPhone(): string
    {
        return PhoneNormalizer::format($this->phone);
    }

    /**
     * @return list<string>
     */
    public function preferredTimeLabels(): array
    {
        $map = config('ecocity.preferred_times', trans('ecocity.preferred_times'));
        $labels = [];
        foreach ((array) $this->preferred_times as $key) {
            $labels[] = $map[$key] ?? (string) $key;
        }

        return $labels;
    }
}
