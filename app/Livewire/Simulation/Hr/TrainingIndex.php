<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\TrainingStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimTraining;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\TrainingHours;
use App\Simulation\Hr\TrainingNeed;
use App\Simulation\Hr\TrainingNeeds;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Pelatihan" (dokumen Bu Arum, pengembangan U-05A: "pelatihan"; rancangan 19 C, tafsiran bawaan 2):
 * kebutuhan pelatihan dihitung otomatis (P-1 kompetensi wajib jadwal), kegiatan pelatihan (PLT-) dengan
 * persetujuan Pimpinan dan hasil per peserta, serta jam pelatihan 12 bulan terakhir per pegawai vs target.
 */
class TrainingIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['kebutuhan' => 'Kebutuhan pelatihan', 'kegiatan' => 'Kegiatan pelatihan', 'jam' => 'Jam pelatihan'];

    #[Url(as: 'tab')]
    public string $tab = 'kebutuhan';

    #[Url(as: 'unit')]
    public string $unit = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'kebutuhan';
        }
    }

    /**
     * Jam pelatihan 12 bulan terakhir per pegawai aktif (dipakai juga cetak).
     *
     * @return Collection<int, array{employee: SimEmployee, hours: float, target: float, met: bool}>
     */
    public static function hourRows(SimWorkspace $workspace, string $unit = ''): Collection
    {
        $hours = app(TrainingHours::class)->lastTwelveMonths();
        $target = HrDevelopmentSettings::for($workspace)->trainingHoursTarget;

        return SimEmployee::query()
            ->with('serviceUnit')
            ->where('is_active', true)
            ->whereDate('started_on', '<=', now())
            ->when(ctype_digit($unit), fn ($q) => $q->where('sim_service_unit_id', (int) $unit))
            ->orderBy('employee_number')
            ->get()
            ->map(fn (SimEmployee $employee) => [
                'employee' => $employee,
                'hours' => (float) ($hours[$employee->id] ?? 0),
                'target' => $target,
                'met' => (float) ($hours[$employee->id] ?? 0) >= $target,
            ])
            ->sortBy([fn ($a, $b) => $a['hours'] <=> $b['hours'], fn ($a, $b) => $a['employee']->employee_number <=> $b['employee']->employee_number])
            ->values();
    }

    public function render(TrainingNeeds $needs): View
    {
        $allNeeds = $needs->all($this->workspace);
        $shownNeeds = ctype_digit($this->unit) ? $allNeeds->filter(fn (TrainingNeed $need) => $need->employee->sim_service_unit_id === (int) $this->unit)->values() : $allNeeds;
        $trainings = SimTraining::query()->withCount([
            'participants',
            'participants as passed_count' => fn ($q) => $q->where('result', 'passed'),
        ])->orderByDesc('starts_on')->orderByDesc('id')->get();
        $hourRows = $this->tab === 'jam' ? self::hourRows($this->workspace, $this->unit) : collect();
        $all = self::hourRows($this->workspace);

        return $this->simView('livewire.simulation.hr.training-index', 'Pelatihan', [
            'tabs' => self::TABS,
            'needs' => $shownNeeds,
            'topics' => $allNeeds->filter(fn (TrainingNeed $need) => $need->plannedTraining === null)->groupBy('topic')->map->count(),
            'trainings' => $trainings,
            'hourRows' => $hourRows,
            'target' => HrDevelopmentSettings::for($this->workspace)->trainingHoursTarget,
            'units' => SimServiceUnit::query()->whereHas('employees')->orderBy('code')->get(),
            'canManage' => HrAccess::allows(SimAbility::ManageTraining),
            'canApprove' => HrAccess::allows(SimAbility::ApproveHrDecisions),
            'stats' => [
                'needs' => $allNeeds->count(),
                'unplanned' => $allNeeds->whereNull('plannedTraining')->count(),
                'waiting' => $trainings->where('status', TrainingStatus::Submitted)->count(),
                'average' => $all->isEmpty() ? 0 : round($all->avg('hours'), 1),
            ],
        ]);
    }
}
