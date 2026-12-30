<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\SaveRisk;
use App\Enums\QualityActionSource;
use App\Enums\RiskLevel;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\CreatesQualityActions;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityUnit;
use App\Models\Simulation\SimRisk;
use App\Models\SimWorkspace;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityActionSources;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * U-04 "Register Risiko" (tambahan dari dokumen lama Bu Arum, keputusan user 30 Des 2026): identifikasi risiko per
 * proses, skor awal kemungkinan × dampak (5 × 5), pengendalian yang ada, tindakan mitigasi, dan skor residual
 * (perkiraan → dinilai setelah semua mitigasi ditutup efektif).
 */
class RiskIndex extends Component
{
    use CreatesQualityActions;
    use InteractsWithSimulation;

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'tingkat')]
    public string $level = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $editingId = null;

    /** @var array<string, string> */
    public array $form = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
    }

    public function create(): void
    {
        $this->editingId = null;
        $this->resetValidation();
        $this->form = ['unit_id' => '', 'process' => '', 'risk' => '', 'cause' => '', 'impact_text' => '', 'existing_controls' => '', 'likelihood' => '', 'impact' => '', 'owner_id' => '', 'residual_likelihood' => '', 'residual_impact' => '', 'residual_note' => ''];
        Flux::modal('risk-form')->show();
    }

    public function edit(int $risk): void
    {
        $model = SimRisk::query()->findOrFail($risk);
        $this->editingId = $model->id;
        $this->resetValidation();
        $this->form = [
            'unit_id' => (string) $model->sim_quality_unit_id,
            'process' => $model->process,
            'risk' => $model->risk,
            'cause' => $model->cause,
            'impact_text' => $model->impact_text,
            'existing_controls' => (string) $model->existing_controls,
            'likelihood' => (string) $model->likelihood,
            'impact' => (string) $model->impact,
            'owner_id' => (string) $model->owner_employee_id,
            'residual_likelihood' => (string) $model->residual_likelihood,
            'residual_impact' => (string) $model->residual_impact,
            'residual_note' => (string) $model->residual_note,
        ];
        Flux::modal('risk-form')->show();
    }

    public function save(SaveRisk $save): void
    {
        $risk = $this->attempt(fn () => $save->handle($this->editingId ? SimRisk::query()->findOrFail($this->editingId) : null, $this->form));
        if ($risk instanceof SimRisk) {
            Flux::modal('risk-form')->close();
            Flux::toast("Skor awal {$risk->score} ({$risk->level->label()})".($risk->residual_level ? " · residual {$risk->residual_score} ({$risk->residual_level->label()}, {$risk->residual_status->label()})" : ''), heading: "Risiko {$risk->risk_number} disimpan", variant: 'success');
        }
    }

    public function actionForRisk(int $risk): void
    {
        $model = SimRisk::query()->findOrFail($risk);
        $this->startAction(QualityActionSource::Risk, $model->id);
    }

    public function render(): View
    {
        $all = SimRisk::query()->get(['id', 'likelihood', 'impact', 'level', 'residual_likelihood', 'residual_impact', 'residual_level']);
        $risks = SimRisk::query()->with(['unit:id,name', 'owner:id,name'])
            ->when($this->unit !== '', fn ($q) => $q->where('sim_quality_unit_id', (int) $this->unit))
            ->when(RiskLevel::tryFrom($this->level), fn ($q, RiskLevel $l) => $q->where('level', $l->value))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('risk_number', 'like', '%'.trim($this->search).'%')->orWhere('risk', 'like', '%'.trim($this->search).'%')->orWhere('process', 'like', '%'.trim($this->search).'%')))
            ->orderByDesc('score')->orderBy('risk_number')->get();

        $actions = SimQualityAction::query()->with('pic:id,name')->fromSource(QualityActionSource::Risk, $risks->modelKeys())->orderBy('id')->get()->groupBy('source_id');

        return $this->simView('livewire.simulation.quality.risk-index', 'Register Risiko', [
            'risks' => $risks,
            'actionsByRisk' => $actions,
            'initialMatrix' => $all->groupBy(fn ($r) => $r->likelihood.'-'.$r->impact)->map->count(),
            'residualMatrix' => $all->whereNotNull('residual_likelihood')->groupBy(fn ($r) => $r->residual_likelihood.'-'.$r->residual_impact)->map->count(),
            'counts' => [
                'all' => $all->count(),
                'high' => $all->filter(fn ($r) => in_array($r->level, [RiskLevel::High, RiskLevel::VeryHigh], true))->count(),
                'residual' => $all->whereNotNull('residual_likelihood')->count(),
                'residualHigh' => $all->filter(fn ($r) => in_array($r->residual_level, [RiskLevel::High, RiskLevel::VeryHigh], true))->count(),
            ],
            'canManage' => QualityAccess::allows(SimAbility::ManageRisks),
            'canAct' => QualityActionSources::canCreate(QualityActionSource::Risk),
            'levels' => RiskLevel::cases(),
            'units' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
            ...$this->actionFormData(),
        ]);
    }
}
