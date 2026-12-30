<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\SaveQualityTrendNote;
use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementStatus;
use App\Enums\QualityActionSource;
use App\Enums\QualityPeriodType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\CreatesQualityActions;
use App\Livewire\Simulation\Quality\Concerns\ManagesMeasurements;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityTrendNote;
use App\Models\SimWorkspace;
use App\Simulation\Quality\AutoIndicatorSources;
use App\Simulation\Quality\IndicatorRekap;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityActionSources;
use App\Simulation\Quality\QualityDashboard;
use App\Simulation\Quality\QualityPeriod;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Lembar satu indikator mutu: profil (14 kolom master + PJ), tren capaian 6 periode terhadap target,
 * pengukuran per periode dan unit, panel Telusuri untuk indikator otomatis (dokumen asal pembilang &
 * penyebut), serta catatan analisis tren per periode oleh Tim Mutu.
 */
class IndicatorShow extends Component
{
    use CreatesQualityActions;
    use InteractsWithSimulation;
    use ManagesMeasurements;

    #[Locked]
    public int $indicatorId;

    #[Url(as: 'telusuri')]
    public ?int $trace = null;

    #[Locked]
    public string $notePeriod = '';

    public string $noteText = '';

    public function mount(SimWorkspace $workspace, int $indicator): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
        $this->indicatorId = SimQualityIndicator::query()->findOrFail($indicator)->id;
    }

    public function openNote(int|string $periodStart): void
    {
        $periodStart = self::periodArg($periodStart);
        $note = SimQualityTrendNote::query()->where('sim_quality_indicator_id', $this->indicatorId)->whereDate('period_start', $periodStart)->first();
        $this->resetValidation();
        $this->notePeriod = $periodStart;
        $this->noteText = (string) $note?->note;
        Flux::modal('trend-note')->show();
    }

    public function saveNote(SaveQualityTrendNote $save): void
    {
        $this->validate(['noteText' => ['nullable', 'string', 'max:2000']], attributes: ['noteText' => 'catatan']);
        $indicator = SimQualityIndicator::query()->findOrFail($this->indicatorId);

        if ($this->attempt(fn () => $save->handle($indicator, $this->notePeriod, $this->noteText) ?? true, trim($this->noteText) === '' ? 'Catatan analisis dihapus.' : 'Catatan analisis tren disimpan.') !== null) {
            Flux::modal('trend-note')->close();
        }
    }

    /** Tindak lanjut dari pengukuran tervalidasi yang tidak tercapai (Bu Arum: tindak lanjut perbaikan). */
    public function actionForMeasurement(int $measurement): void
    {
        $model = SimQualityMeasurement::query()->where('sim_quality_indicator_id', $this->indicatorId)->findOrFail($measurement);
        $this->startAction(QualityActionSource::Measurement, $model->id);
    }

    public function render(): View
    {
        $indicator = SimQualityIndicator::query()->with(['unit.serviceUnit', 'pic', 'measurements' => fn ($q) => $q->with(['unit', 'enterer:id,name', 'validator:id,name'])->orderByDesc('period_start'), 'trendNotes.author:id,name'])->findOrFail($this->indicatorId);
        $current = QualityPeriod::containing($indicator->period_type, CarbonImmutable::now());
        $last = QualityDashboard::lastFinished($indicator->period_type);
        $status = app(QualityDashboard::class)->status($indicator, $last);

        $byPeriod = $indicator->measurements->groupBy(fn (SimQualityMeasurement $m) => $m->period_start->toDateString());
        $periods = array_reverse([...$last->trail(QualityDashboard::TREND_PERIODS), $current]);
        $traced = $this->trace !== null ? $indicator->measurements->firstWhere('id', $this->trace) : null;
        $traceRefs = $traced?->source_refs;

        return $this->simView('livewire.simulation.quality.indicator-show', $indicator->code.' '.$indicator->name, [
            'indicator' => $indicator,
            'status' => $status,
            'periods' => array_map(fn (QualityPeriod $p) => [
                'period' => $p,
                'measurements' => $byPeriod->get($p->key(), collect())->sortBy(fn (SimQualityMeasurement $m) => ($m->sim_quality_unit_id === $indicator->sim_quality_unit_id ? '0' : '1').$m->unit->name)->values(),
                'rekap' => IndicatorRekap::from($indicator, $byPeriod->get($p->key(), collect())),
                'note' => $indicator->trendNotes->first(fn (SimQualityTrendNote $n) => $n->period_start->toDateString() === $p->key()),
            ], $periods),
            'source' => $indicator->isAuto() ? AutoIndicatorSources::describe($indicator->auto_source) : null,
            'traced' => $traced,
            'traceFailed' => is_array($traceRefs) ? array_values(array_diff($traceRefs['denominator'] ?? [], $traceRefs['numerator'] ?? [])) : [],
            'notePeriodLabel' => $this->notePeriod !== '' ? QualityPeriod::fromStart($indicator->period_type, $this->notePeriod)->label() : '',
            'isSemester' => $indicator->period_type === QualityPeriodType::Semester,
            ...$this->measurementFormData(),
            ...$this->actionFormData(),
            'canAct' => QualityActionSources::canCreate(QualityActionSource::Measurement),
            'measurementActions' => SimQualityAction::query()->fromSource(QualityActionSource::Measurement, $indicator->measurements->filter(fn (SimQualityMeasurement $m) => $m->status === MeasurementStatus::Validated && $m->outcome === MeasurementOutcome::NotAchieved)->modelKeys())->get(['id', 'action_number', 'status', 'source_id'])->groupBy('source_id'),
        ]);
    }
}
