<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\User;

/**
 * Kelola Pengguna hanya untuk Kepala Lab (AGENT.md §4.1).
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasRole(AppRole::KepalaLab->value);
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole(AppRole::KepalaLab->value);
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->hasRole(AppRole::KepalaLab->value);
    }
}
