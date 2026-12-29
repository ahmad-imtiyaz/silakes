<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\PerformanceReviewStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Penilaian Kinerja" (dokumen Bu Arum, pengembangan U-05A: "kinerja"; rancangan 19 E, ✅ Keputusan 3):
 * daftar penilaian (PKP-) dengan status alurnya, dan daftar pegawai aktif dengan penilaian terakhir.
 * Nilai = sasaran kerja 60% + kehadiran 20% + jam pelatihan 10% + dokumen izin 10% (bobot paket).
 */
class PerformanceIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['penilaian' => 'Penilaian kinerja', 'pegawai' => 'Pegawai & penilaian terakhir'];

    #[Url(as: 'tab')]
    public string $tab = 'penilaian';

    #[Url(as: 'unit')]
    public string $unit = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');
        HrAccess::applyDueChanges();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'penilaian';
        }
    }

    public function render(): View
    {
        $reviews = SimPerformanceReview::query()
            ->with(['employee.serviceUnit'])
            ->when(ctype_digit($this->unit), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('sim_service_unit_id', (int) $this->unit)))
            ->orderByDesc('period_end')->orderByDesc('id')
            ->get();
        $all = $this->unit === '' ? $reviews : SimPerformanceReview::query()->get(['id', 'status', 'score']);

        $employees = $this->tab === 'pegawai'
            ? SimEmployee::query()->with('serviceUnit')
                ->where('is_active', true)->whereDate('started_on', '<=', now())
                ->when(ctype_digit($this->unit), fn ($q) => $q->where('sim_service_unit_id', (int) $this->unit))
                ->orderBy('employee_number')->get()
            : collect();
        $byEmployee = $reviews->groupBy('sim_employee_id');
        $finalized = $all->where('status', PerformanceReviewStatus::Finalized);
        $weights = HrDevelopmentSettings::for($this->workspace)->performanceWeights;

        return $this->simView('livewire.simulation.hr.performance-index', 'Penilaian Kinerja', [
            'tabs' => self::TABS,
            'reviews' => $reviews,
            'employees' => $employees,
            'latest' => $byEmployee->map(fn ($items) => $items->firstWhere('status', PerformanceReviewStatus::Finalized)),
            'open' => $byEmployee->map(fn ($items) => $items->first(fn (SimPerformanceReview $review) => ! $review->isFinalized())),
            'units' => SimServiceUnit::query()->whereHas('employees')->orderBy('code')->get(),
            'weights' => $weights,
            'canAssess' => HrAccess::allows(SimAbility::AssessPerformance),
            'canRespond' => HrAccess::allows(SimAbility::RespondPerformance),
            'canFinalize' => HrAccess::allows(SimAbility::FinalizePerformance),
            'stats' => [
                'draft' => $all->filter(fn ($review) => in_array($review->status, [PerformanceReviewStatus::Draft, PerformanceReviewStatus::Returned], true))->count(),
                'submitted' => $all->where('status', PerformanceReviewStatus::Submitted)->count(),
                'responded' => $all->where('status', PerformanceReviewStatus::Responded)->count(),
                'finalized' => $finalized->count(),
                'average' => $finalized->isEmpty() ? null : round((float) $finalized->avg('score'), 2),
            ],
        ]);
    }
}
