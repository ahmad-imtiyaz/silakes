<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\PracticumSession;
use App\Models\User;

/**
 * Hak akses sesi praktikum (AGENT.md §4.1).
 */
class PracticumSessionPolicy
{
    public function view(User $user, PracticumSession $session): bool
    {
        return $this->manage($user, $session)
            || $user->hasAnyRole([AppRole::KepalaLab->value, AppRole::Laboran->value])
            || $session->practicumClass->students()->whereKey($user->id)->exists();
    }

    /**
     * Menyiapkan, membuka, menutup sesi, dan membagi peran: hanya dosen pengampu kelas.
     */
    public function manage(User $user, PracticumSession $session): bool
    {
        return $session->practicumClass->lecturer_id === $user->id;
    }
}
