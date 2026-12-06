<?php

namespace App\Models;

use App\Enums\MembershipLeaveReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMembership extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'user_id',
        'is_captain',
        'joined_at',
        'left_at',
        'leave_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_captain' => 'boolean',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'leave_reason' => MembershipLeaveReason::class,
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
