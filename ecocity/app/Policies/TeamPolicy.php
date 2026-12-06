<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): bool
    {
        if ($team->isDisbanded()) {
            return $user->isAdmin();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    public function update(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function manage(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $user->isCaptainOf($team);
    }

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }

    public function leave(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }
}
