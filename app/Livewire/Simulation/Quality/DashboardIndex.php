<?php

namespace App\Livewire\Simulation\Quality;

use App\Enums\MeasurementOutcome;
use App\Enums\QualityCategory;
use App\Enums\QualityPeriodType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use App\Simulation\Quality\IndicatorStatus;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityDashboard;
use App\Simulation\Quality\QualitySafetySummary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * U-04 "Dashboard Mutu" (kiriman Bu Arum 30 Des 2026: "memantau capaian indikator, tren, dan tindak lanjut
 * yang melewati tenggat"). Bagian indikator: capaian periode terakhir yang selesai, tren 6 periode, tanda
 * perlu perhatian, dan ringkasan per unit. Tindak lanjut, insiden, audit, dan risiko menyusul di 27-5.
 */
class DashboardIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'kategori')]
    public string $category = '';

    #[Url(as: 'capaian')]
    public string $outcome = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure(dashboard: true);
    }

    /**
     * @param  Collection<int, IndicatorStatus>  $statuses
     * @return Collection<int, array{name: string, total: int, achieved: int, not_achieved: int, other: int}>
     */
    public static function byUnit(Collection $statuses): Collection
    {
        return $statuses->groupBy(fn (IndicatorStatus $s) => $s->indicator->unit->name)
            ->map(fn (Collection $rows, string $name) => [
                'name' => $name,
                'total' => $rows->count(),
                'achieved' => $rows->filter(fn (IndicatorStatus $s) => $s->rekap->achievement->outcome === MeasurementOutcome::Achieved)->count(),
                'not_achieved' => $rows->filter(fn (IndicatorStatus $s) => $s->rekap->achievement->outcome === MeasurementOutcome::NotAchieved)->count(),
                'other' => $rows->filter(fn (IndicatorStatus $s) => ! $s->rekap->achievement->outcome->hasResult())->count(),
            ])
            ->sortByDesc('not_achieved')->values();
    }

    public function render(QualityDashboard $dashboard): View
    {
        $all = $dashboard->indicators();
        $category = QualityCategory::tryFrom($this->category);
        $outcome = MeasurementOutcome::tryFrom($this->outcome);

        $statuses = $all
            ->when($category, fn ($c) => $c->filter(fn (IndicatorStatus $s) => $s->indicator->category === $category))
            ->when($this->unit !== '', fn ($c) => $c->filter(fn (IndicatorStatus $s) => $s->indicator->unit->name === $this->unit))
            ->when($outcome, fn ($c) => $c->filter(fn (IndicatorStatus $s) => $s->rekap->achievement->outcome === $outcome))
            ->values();

        return $this->simView('livewire.simulation.quality.dashboard-index', 'Dashboard Mutu', [
            'statuses' => $statuses,
            'tally' => QualityDashboard::tally($all),
            'total' => $all->count(),
            'attention' => $all->filter(fn (IndicatorStatus $s) => $s->isDeclining() || $s->isRepeatedlyBelowTarget())->values(),
            'pendingDrafts' => $all->sum(fn (IndicatorStatus $s) => $s->draftCount()),
            'units' => self::byUnit($all),
            'unitNames' => $all->map(fn (IndicatorStatus $s) => $s->indicator->unit->name)->unique()->sort()->values(),
            'periodLabel' => QualityDashboard::lastFinished(QualityPeriodType::Monthly)->label(),
            'categories' => QualityCategory::cases(),
            'outcomes' => MeasurementOutcome::cases(),
            'canOpenIndicators' => QualityAccess::canOpen(),
            'safety' => app(QualitySafetySummary::class)->summary(),
            'canOpenIncidents' => QualityAccess::canViewAny(SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister),
        ]);
    }
}
