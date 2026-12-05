<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function create(User $user): bool
    {
        return ! $user->isAdmin() && $user->activeMembership()->doesntExist();
    }

    public function update(User $user, Team $team): bool
    {
        return ! $team->is_disbanded && $user->isCaptainOf($team);
    }

    public function manage(User $user, Team $team): bool
    {
        return ! $team->is_disbanded && $user->isCaptainOf($team);
    }
}
