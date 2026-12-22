<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Models\SimWorkspace;
use App\Models\User;

/**
 * Lapis pertama hak akses simulasi: siapa boleh masuk workspace mana.
 * Mahasiswa hanya workspace miliknya/kelompoknya; dosen hanya workspace di kelasnya.
 */
class SimWorkspacePolicy
{
    public function view(User $user, SimWorkspace $workspace): bool
    {
        return $workspace->hasMember($user)
            || $workspace->isSupervisedBy($user)
            || $user->hasRole(AppRole::KepalaLab->value);
    }

    /**
     * Bekerja (mengubah data) hanya saat sesi berjalan, hasil belum dikumpulkan, dan bila sudah
     * diberi peran simulasi. Setelah dikumpulkan, ruang simulasi menjadi mode baca.
     */
    public function work(User $user, SimWorkspace $workspace): bool
    {
        return $workspace->session->status === SessionStatus::Running
            && ! in_array($workspace->submission?->status, [SubmissionStatus::Submitted, SubmissionStatus::Graded], true)
            && $workspace->hasMember($user)
            && $workspace->rolesFor($user) !== [];
    }

    /**
     * Membaca seluruh data workspace (mode pantau) bagi dosen pengampu.
     */
    public function supervise(User $user, SimWorkspace $workspace): bool
    {
        return $workspace->isSupervisedBy($user);
    }

    public function manageRoles(User $user, SimWorkspace $workspace): bool
    {
        return $workspace->isSupervisedBy($user)
            && in_array($workspace->session->status, [SessionStatus::Ready, SessionStatus::Running], true);
    }

    public function reset(User $user, SimWorkspace $workspace): bool
    {
        return $this->manageRoles($user, $workspace);
    }
}
