<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\User;

/**
 * Pemeliharaan berkala: laboran mengelola, Kepala Lab melihat.
 */
class MaintenancePlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(AppRole::Laboran->value);
    }
}
