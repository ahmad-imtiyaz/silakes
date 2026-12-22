<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Enums\ScenarioStatus;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ScenarioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(AppRole::Dosen->value);
    }

    /**
     * Pemilik, Kepala Lab, dosen lain (bila sudah terbit), dan mahasiswa di kelas yang memakai skenario ini.
     */
    public function view(User $user, Scenario $scenario): bool
    {
        return $scenario->owner_id === $user->id
            || $user->hasRole(AppRole::KepalaLab->value)
            || ($scenario->status === ScenarioStatus::Published && $user->hasRole(AppRole::Dosen->value))
            || $scenario->sessions()->whereHas('practicumClass.students', fn (Builder $q) => $q->whereKey($user->id))->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(AppRole::Dosen->value);
    }

    public function update(User $user, Scenario $scenario): bool
    {
        return $scenario->owner_id === $user->id;
    }

    public function delete(User $user, Scenario $scenario): bool
    {
        return $scenario->owner_id === $user->id;
    }

    /**
     * Menyalin skenario sendiri, atau skenario terbit milik dosen lain untuk dipakai ulang.
     */
    public function duplicate(User $user, Scenario $scenario): bool
    {
        return $user->hasRole(AppRole::Dosen->value)
            && ($scenario->owner_id === $user->id || $scenario->status === ScenarioStatus::Published);
    }

    public function schedule(User $user, Scenario $scenario): bool
    {
        return $scenario->owner_id === $user->id;
    }
}
