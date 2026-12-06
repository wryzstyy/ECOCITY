<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Enums\TeamJoinRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'normalized_name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'disbanded_at' => 'datetime',
        ];
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class)->whereNull('left_at');
    }

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)
            ->whereNull('left_at')
            ->where('is_captain', true);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function pendingJoinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class)
            ->where('status', TeamJoinRequestStatus::Pending->value);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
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

    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ]);
    }
}
