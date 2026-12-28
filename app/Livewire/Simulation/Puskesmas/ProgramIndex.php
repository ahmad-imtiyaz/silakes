<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Puskesmas\Concerns\ManagesProgramForm;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimRegion;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Menu "Profil Program & Indikator" (dokumen Bu Arum U-06: "Definisikan masalah prioritas, klaster atau
 * program, sasaran, target, wilayah, indikator, pembilang, penyebut, sumber verifikasi, dan penanggung jawab."
 * Keluaran: "Profil program dan kamus indikator"). Daftar program; detail di ProgramShow.
 */
class ProgramIndex extends Component
{
    use InteractsWithSimulation;
    use ManagesProgramForm;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();

        return $this->simView('livewire.simulation.puskesmas.program-index', 'Profil Program & Indikator', [
            'programs' => SimProgram::query()->with(['pic', 'indicators'])->withCount('activities')->orderByDesc('is_active')->orderBy('code')->get(),
            'regions' => SimRegion::query()->pluck('name', 'id'),
            'settings' => PuskesmasSettings::for($this->workspace),
            ...$this->programFormOptions(),
        ]);
    }
}
