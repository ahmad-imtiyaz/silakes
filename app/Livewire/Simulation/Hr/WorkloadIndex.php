<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\WorkloadAnalysisStatus;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\Hr\WorkloadCase;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Analisis Beban Kerja" (dokumen Bu Arum U-05A: "Masukkan kegiatan, volume, norma waktu, waktu
 * kerja efektif, dan unsur penunjang sesuai metode latihan. Tampilkan asumsi, kebutuhan, tenaga
 * tersedia, serta selisih." Keluaran: "Lembar perhitungan dan usulan tenaga").
 */
class WorkloadIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenPlanning(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');
    }

    public function render(WorkloadCalculator $calculator, StaffCounter $staff): View
    {
        $analyses = SimWorkloadAnalysis::query()->with(['serviceUnit', 'activities', 'preparer:id,name'])
            ->when(WorkloadAnalysisStatus::tryFrom($this->status), fn ($q, WorkloadAnalysisStatus $status) => $q->where('status', $status->value))
            ->orderByDesc('year')->orderByDesc('id')
            ->get();

        // Draf dihitung dari isinya saat ini; lembar final memakai angka yang dibekukan saat finalisasi.
        $rows = [];
        foreach ($analyses as $analysis) {
            $result = null;
            try {
                $result = $calculator->forAnalysis($analysis);
            } catch (BusinessRuleException) {
                // Lembar lama yang tidak bisa dihitung tetap tampil tanpa angka.
            }

            $available = $analysis->isDraft() ? $staff->available($analysis->sim_service_unit_id, $analysis->profession) : (int) $analysis->available_staff;
            $required = $analysis->isDraft() ? $result?->required : (float) $analysis->required_staff;
            $rounded = $required !== null ? (int) round($required) : null;

            $rows[$analysis->id] = [
                'required' => $required,
                'rounded' => $rounded,
                'available' => $available,
                'gap' => $rounded !== null ? $available - $rounded : null,
                'proposed' => $analysis->isDraft() ? ($analysis->proposed_change ?? ($rounded !== null ? $rounded - $available : null)) : $analysis->proposed_change,
            ];
        }

        return $this->simView('livewire.simulation.hr.workload-index', 'Analisis Beban Kerja', [
            'analyses' => $analyses,
            'rows' => $rows,
            // Kasus latihan hanya menampilkan data masukan; hasilnya dihitung mahasiswa di lembar ABK.
            'case' => WorkloadCase::for($this->workspace),
            'canManage' => HrAccess::allows(SimAbility::ManageWorkload),
            'statuses' => WorkloadAnalysisStatus::cases(),
            'stats' => [
                'final' => SimWorkloadAnalysis::query()->where('status', WorkloadAnalysisStatus::Final->value)->count(),
                'draft' => SimWorkloadAnalysis::query()->where('status', WorkloadAnalysisStatus::Draft->value)->count(),
                'short' => $analyses->filter(fn (SimWorkloadAnalysis $a) => ! $a->isDraft() && ($rows[$a->id]['gap'] ?? 0) < 0)->count(),
            ],
        ]);
    }
}
