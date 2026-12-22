<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SimRoleController
{
    /**
     * Pemilih "Bertugas sebagai": hanya peran yang memang diberikan dosen.
     */
    public function __invoke(Request $request, SimWorkspace $workspace): RedirectResponse
    {
        $role = SimRole::tryFrom((string) $request->input('role'));

        abort_unless($role !== null && in_array($role, $workspace->rolesFor($request->user()), true), 403, 'Peran ini tidak diberikan kepada Anda.');

        $request->session()->put(InteractsWithSimulation::roleSessionKey($workspace), $role->value);

        // Tetap di halaman yang sama; menu & tombol menyesuaikan peran baru.
        $back = url()->previous();

        return str_starts_with($back, route('sim.home', $workspace))
            ? redirect()->to($back)
            : redirect()->route('sim.home', $workspace);
    }
}
