<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\PhoneNormalizer;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Поля role, is_blocked и blocked_* намеренно исключены из $fillable (защита от массового присваивания).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'must_change_password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function formattedPhone(): string
    {
        return PhoneNormalizer::format($this->phone);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('left_at');
    }

    public function currentTeam(): ?Team
    {
        $membership = $this->relationLoaded('activeMembership')
            ? $this->activeMembership
            : $this->activeMembership()->with('team')->first();

        return $membership?->team;
    }

    public function isCaptainOf(?Team $team): bool
    {
        if ($team === null) {
            return false;
        }

        $membership = $this->relationLoaded('activeMembership')
            ? $this->activeMembership
            : $this->activeMembership()->first();

        return $membership !== null
            && $membership->team_id === $team->id
            && $membership->is_captain;
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class, 'created_user_id');
    }

    public function eventParticipations(): HasMany
    {
        return $this->hasMany(EventRegistrationParticipant::class);
    }
}
