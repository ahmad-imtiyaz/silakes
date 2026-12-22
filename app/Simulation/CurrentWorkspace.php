<?php

namespace App\Simulation;

use App\Enums\SimRole;
use App\Models\SimWorkspace;
use Closure;

/**
 * Menyimpan workspace (sandbox) dan peran simulasi yang sedang aktif untuk request ini.
 *
 * Diisi oleh middleware rute simulasi. Selama terisi, semua model Sim* otomatis
 * difilter ke workspace ini (lihat WorkspaceScope) dan data baru otomatis
 * diberi sim_workspace_id-nya (lihat BelongsToWorkspace).
 */
class CurrentWorkspace
{
    private ?SimWorkspace $workspace = null;

    private ?SimRole $role = null;

    public function set(SimWorkspace $workspace, ?SimRole $role = null): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
    }

    public function clear(): void
    {
        $this->workspace = null;
        $this->role = null;
    }

    public function get(): ?SimWorkspace
    {
        return $this->workspace;
    }

    public function id(): ?int
    {
        return $this->workspace?->id;
    }

    public function has(): bool
    {
        return $this->workspace !== null;
    }

    public function role(): ?SimRole
    {
        return $this->role;
    }

    /**
     * Jalankan sebuah proses di dalam workspace tertentu, lalu kembalikan keadaan sebelumnya.
     * Dipakai seeder paket data dan test.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(SimWorkspace $workspace, Closure $callback, ?SimRole $role = null): mixed
    {
        $previousWorkspace = $this->workspace;
        $previousRole = $this->role;

        $this->set($workspace, $role);

        try {
            return $callback();
        } finally {
            $this->workspace = $previousWorkspace;
            $this->role = $previousRole;
        }
    }
}
