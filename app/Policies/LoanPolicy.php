<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\User;

/**
 * Peminjaman alat (AGENT.md §4.1): mahasiswa dan dosen mengajukan, laboran mengelola, Kepala Lab melihat.
 */
class LoanPolicy
{
    public function request(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Mahasiswa->value, AppRole::Dosen->value]);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(AppRole::Laboran->value);
    }

    public function cancel(User $user, Loan $loan): bool
    {
        return in_array($loan->status, [LoanStatus::Requested, LoanStatus::Approved], true)
            && ($loan->borrower_id === $user->id || $this->manage($user));
    }
}
