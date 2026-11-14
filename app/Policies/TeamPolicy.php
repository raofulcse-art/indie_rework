<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function create(User $user): bool
    {
        if (! $user->can('create team') || $user->staffMemberships()->exists()) {
            return false;
        }

        return ! $user->player?->activeTeams()->exists();
    }

    public function view(User $user, Team $team): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->staffMemberships()->where('team_id', $team->id)->exists()) {
            return true;
        }

        return $user->player?->activeTeams()
            ->whereKey($team->id)
            ->exists() ?? false;
    }
}