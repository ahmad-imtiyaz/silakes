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

    /**
     * Dosen pengampu sesi: boleh membaca semua data workspace, tetapi tidak mengubahnya.
     */
    private bool $supervisor = false;

    /**
     * Anggota yang hanya boleh melihat (hasil sudah dikumpulkan atau sesi tidak berjalan):
     * menu sesuai perannya tetap tampil, tetapi semua tindakan pengubah data ditolak.
     */
    private bool $readOnly = false;

    public function set(SimWorkspace $workspace, ?SimRole $role = null, bool $supervisor = false, bool $readOnly = false): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
        $this->supervisor = $supervisor;
        $this->readOnly = $readOnly;
    }

    public function clear(): void
    {
        $this->workspace = null;
        $this->role = null;
        $this->supervisor = false;
        $this->readOnly = false;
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

    public function isSupervisor(): bool
    {
        return $this->supervisor;
    }

    public function isReadOnly(): bool
    {
        return $this->readOnly;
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
    public function run(SimWorkspace $workspace, Closure $callback, ?SimRole $role = null, bool $supervisor = false): mixed
    {
        $previous = [$this->workspace, $this->role, $this->supervisor, $this->readOnly];

        $this->set($workspace, $role, $supervisor);

        try {
            return $callback();
        } finally {
            [$this->workspace, $this->role, $this->supervisor, $this->readOnly] = $previous;
        }
    }
}
