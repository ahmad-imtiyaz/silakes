<?php

namespace App\Livewire\Simulation\Access;

use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Matriks pengguna dan hak akses (dokumen Bu Arum, komponen bersama "Hak akses per peran"):
 * siapa memegang peran apa di ruang simulasi ini, dan tindakan apa yang boleh dilakukan
 * setiap peran. Diambil langsung dari SimRole, jadi selalu sama dengan aturan yang berlaku.
 */
class AccessMatrix extends Component
{
    use InteractsWithSimulation;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
    }

    public function render(): View
    {
        $assignments = $this->workspace->roleAssignments()->with('user')->get();

        return $this->simView('livewire.simulation.access.access-matrix', 'Peran & Hak Akses', [
            'roles' => SimRole::cases(),
            'abilityGroups' => collect(SimAbility::cases())->groupBy(fn (SimAbility $a) => $a->module()),
            'members' => $this->workspace->members()->map(fn ($user) => [
                'user' => $user,
                'roles' => $assignments->where('user_id', $user->id)->pluck('sim_role')->sortBy(fn (SimRole $r) => array_search($r, SimRole::cases(), true))->values(),
            ]),
            'activeRole' => app(CurrentWorkspace::class)->role(),
        ]);
    }
}
