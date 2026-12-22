<?php

namespace App\Simulation;

use App\Enums\SimRole;
use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Masuk ke workspace: memeriksa hak akses lalu mengisi CurrentWorkspace beserta peran aktif.
 * Dipakai middleware rute /simulasi/ws/{workspace}.
 */
class WorkspaceEntry
{
    public function __construct(private CurrentWorkspace $current) {}

    /**
     * @param  SimRole|null  $requestedRole  peran pilihan di "Bertugas sebagai"; diabaikan bila tidak dimiliki
     *
     * @throws AuthorizationException
     */
    public function enter(User $user, SimWorkspace $workspace, ?SimRole $requestedRole = null): void
    {
        $gate = Gate::forUser($user);

        if ($gate->allows('work', $workspace)) {
            $roles = $workspace->rolesFor($user);
            $role = in_array($requestedRole, $roles, true) ? $requestedRole : $roles[0];
            $this->current->set($workspace, $role);

            return;
        }

        if ($gate->allows('supervise', $workspace)) {
            $this->current->set($workspace, null, supervisor: true);

            return;
        }

        if ($gate->allows('view', $workspace)) {
            // Hasil sudah dikumpulkan atau sesi tidak berjalan: anggota melihat sesuai perannya,
            // tanpa bisa mengubah data. Pengguna lain (mis. kepala lab) hanya melihat beranda.
            $roles = $workspace->rolesFor($user);
            $role = $roles === [] ? null : (in_array($requestedRole, $roles, true) ? $requestedRole : $roles[0]);
            $this->current->set($workspace, $role, readOnly: true);

            return;
        }

        throw new AuthorizationException('Anda tidak memiliki akses ke workspace ini.');
    }
}
