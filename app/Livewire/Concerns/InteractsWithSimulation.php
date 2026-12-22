<?php

namespace App\Livewire\Concerns;

use App\Enums\SessionStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFacility;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\SimGate;
use App\Simulation\WorkspaceEntry;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;

/**
 * Dipakai semua halaman simulasi: masuk workspace (cek hak akses + peran aktif) di setiap request,
 * menyiapkan data layout simulasi, dan menampilkan pesan aturan bisnis sebagai notifikasi.
 */
trait InteractsWithSimulation
{
    #[Locked]
    public SimWorkspace $workspace;

    /**
     * Livewire memanggil ini di setiap request lanjutan (klik tombol, isi formulir).
     */
    public function hydrateInteractsWithSimulation(): void
    {
        $this->enterWorkspace();
    }

    /**
     * Panggil di mount() setiap halaman simulasi.
     */
    protected function enterWorkspace(): void
    {
        app(WorkspaceEntry::class)->enter(auth()->user(), $this->workspace, SimRole::tryFrom((string) session(self::roleSessionKey($this->workspace))));
    }

    /** Alasan ruang simulasi hanya bisa dilihat, untuk ditampilkan ke mahasiswa. */
    public static function readOnlyReason(SimWorkspace $workspace): string
    {
        return match (true) {
            $workspace->session->status !== SessionStatus::Running => 'Sesi tidak sedang berjalan',
            $workspace->submission?->status === SubmissionStatus::Graded => 'Hasil kerja sudah dinilai',
            $workspace->submission?->status === SubmissionStatus::Submitted => 'Hasil kerja sudah dikumpulkan',
            default => 'Anda belum diberi peran',
        };
    }

    public static function roleSessionKey(SimWorkspace $workspace): string
    {
        return 'sim_role.'.$workspace->id;
    }

    protected function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }

    /**
     * Jalankan action; pelanggaran aturan bisnis/hak akses tampil sebagai notifikasi merah.
     *
     * @template T
     *
     * @param  callable(): T  $action
     * @return T|null
     */
    protected function attempt(callable $action, ?string $success = null): mixed
    {
        try {
            $result = $action();
        } catch (BusinessRuleException|AuthorizationException $e) {
            Flux::toast($e->getMessage(), heading: 'Tidak bisa diproses', variant: 'danger');

            return null;
        }

        if ($success !== null) {
            Flux::toast($success, variant: 'success');
        }

        return $result;
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    protected function simView(string $view, string $title, array $data = []): View
    {
        $current = app(CurrentWorkspace::class);
        $session = $this->workspace->session;

        return view($view, $data)
            ->layout('layouts::sim', [
                'workspace' => $this->workspace,
                'facility' => SimFacility::query()->first(),
                'activeRole' => $current->role(),
                'roles' => $this->workspace->rolesFor(auth()->user()),
                'supervisor' => $current->isSupervisor(),
                'readOnlyReason' => $current->isReadOnly() ? self::readOnlyReason($this->workspace) : null,
                'backUrl' => $current->isSupervisor()
                    ? route('lecturer.sessions.show', $session)
                    : route('student.practicum.show', $session),
                'gate' => app(SimGate::class),
            ])
            ->title($title);
    }
}
