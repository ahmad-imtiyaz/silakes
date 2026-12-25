<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\PracticumClass;
use App\Models\User;

/**
 * Kelas praktikum (AGENT.md §4.1): dosen mengelola kelas yang ia ampu, Kepala Lab melihat semua.
 */
class PracticumClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Dosen->value, AppRole::KepalaLab->value]);
    }

    public function view(User $user, PracticumClass $class): bool
    {
        return $class->lecturer_id === $user->id || $user->hasRole(AppRole::KepalaLab->value);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(AppRole::Dosen->value);
    }

    /**
     * Mengubah identitas kelas, daftar mahasiswa, dan kelompok: hanya dosen pengampu.
     */
    public function manage(User $user, PracticumClass $class): bool
    {
        return $class->lecturer_id === $user->id;
    }
}
