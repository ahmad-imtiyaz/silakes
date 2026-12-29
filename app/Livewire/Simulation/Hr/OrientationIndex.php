<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\OrientationStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimOrientation;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Orientasi" (dokumen Bu Arum, pengembangan U-05A: "orientasi"; rancangan 19 B, tafsiran bawaan 1):
 * program orientasi (ORT-) setiap pegawai baru, dibuat otomatis saat hasil seleksi disetujui. Kegiatan umum
 * dicentang Bagian SDM, kegiatan unit oleh Kepala Unit setelah pendamping ditunjuk.
 */
class OrientationIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');
    }

    public function render(): View
    {
        $all = SimOrientation::query()
            ->with(['employee.serviceUnit', 'mentor:id,employee_number,name'])
            ->withCount(['items', 'items as done_count' => fn ($q) => $q->whereNotNull('done_at')])
            ->orderByRaw("case when status = 'in_progress' then 0 else 1 end")
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        $rows = OrientationStatus::tryFrom($this->status) !== null ? $all->where('status', OrientationStatus::from($this->status))->values() : $all;

        return $this->simView('livewire.simulation.hr.orientation-index', 'Orientasi', [
            'orientations' => $rows,
            'statuses' => OrientationStatus::cases(),
            'stats' => [
                'running' => $all->where('status', OrientationStatus::InProgress)->count(),
                'completed' => $all->where('status', OrientationStatus::Completed)->count(),
                'noMentor' => $all->where('status', OrientationStatus::InProgress)->whereNull('mentor_employee_id')->count(),
            ],
        ]);
    }
}
