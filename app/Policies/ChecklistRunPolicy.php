<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\User;

/**
 * Checklist kesiapan, penutupan, K3 (AGENT.md §4.1): laboran mengisi, Kepala Lab melihat.
 */
class ChecklistRunPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function run(User $user): bool
    {
        return $user->hasRole(AppRole::Laboran->value);
    }
}
