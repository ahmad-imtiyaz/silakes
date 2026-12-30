<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\SetLabIndicatorSnapshots;
use App\Actions\Lab\Quality\SetLabIndicatorTarget;
use App\Lab\Quality\LabIndicatorCalculator;
use App\Lab\Quality\LabIndicatorResult;
use App\Livewire\Lab\Quality\Concerns\CreatesLabActionPlans;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\AcademicTerm;
use App\Models\LabActionPlan;
use App\Models\LabIndicator;
use App\Models\LabIndicatorSnapshot;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Indikator Mutu Lab (Panduan Bab 9.1, deck hal. 15): tujuh indikator per semester dihitung otomatis, Telusuri
 * sumber, ubah target, tetapkan/buka penetapan, buat RTL untuk indikator tidak tercapai.
 */
#[Title('Indikator Mutu Lab')]
class IndicatorIndex extends Component
{
    use CreatesLabActionPlans;
    use RunsLabQualityActions;

    #[Url(as: 'semester')]
    public string $termId = '';

    #[Url(as: 'telusuri')]
    public string $trace = '';

    #[Locked]
    public ?int $targetIndicatorId = null;

    public string $targetValue = '';

    public string $targetText = '';

    public string $reopenReason = '';

    public function mount(): void
    {
        Gate::authorize('manage-lab-quality');
    }

    private function term(): ?AcademicTerm
    {
        return AcademicTerm::query()->find((int) $this->termId) ?? AcademicTerm::query()->active()->first() ?? AcademicTerm::query()->latest('starts_on')->first();
    }

    public function toggleTrace(int $id): void
    {
        $code = (string) LabIndicator::query()->whereKey($id)->value('code');
        $this->trace = $code === '' || $code === $this->trace ? '' : $code;
    }

    public function openTarget(int $id): void
    {
        $indicator = LabIndicator::query()->findOrFail($id);
        $this->resetErrorBag();
        $this->targetIndicatorId = $indicator->id;
        $this->targetValue = (string) (float) $indicator->target_value;
        $this->targetText = $indicator->target_text;
        Flux::modal('lab-target-form')->show();
    }

    public function saveTarget(SetLabIndicatorTarget $set): void
    {
        $indicator = LabIndicator::query()->findOrFail($this->targetIndicatorId);
        if ($this->attempt(fn () => $set->handle($indicator, $this->targetValue, $this->targetText, $this->actor()), 'Target '.$indicator->code.' diperbarui.') !== null) {
            Flux::modal('lab-target-form')->close();
        }
    }

    public function setSnapshots(SetLabIndicatorSnapshots $set): void
    {
        $term = $this->term();
        if ($term !== null) {
            $this->attempt(fn () => $set->handle($term, $this->actor()), 'Capaian '.$term->name.' ditetapkan dan dibekukan.');
        }
    }

    public function reopenSnapshots(SetLabIndicatorSnapshots $set): void
    {
        $term = $this->term();
        if ($term !== null && $this->attempt(fn () => $set->reopen($term, $this->reopenReason, $this->actor()) ?? true, 'Penetapan dibuka; angka kembali dihitung langsung.') !== null) {
            $this->reopenReason = '';
            Flux::modal('lab-reopen-form')->close();
        }
    }

    public function actionForIndicator(int $id): void
    {
        $indicator = LabIndicator::query()->findOrFail($id);
        $this->startActionPlan('indicator', $indicator->id, "Capaian {$indicator->code} {$indicator->name} belum mencapai target.");
    }

    public function render(): View
    {
        $term = $this->term();
        $indicators = LabIndicator::query()->orderBy('position')->get();
        $snapshots = $term ? LabIndicatorSnapshot::query()->with('setter:id,name')->where('academic_term_id', $term->id)->get()->keyBy('lab_indicator_id') : collect();
        $live = $term && $snapshots->isEmpty() ? (new LabIndicatorCalculator($term))->all($indicators) : [];

        $rows = $indicators->map(function (LabIndicator $indicator) use ($snapshots, $live) {
            $snap = $snapshots->get($indicator->id);
            $result = $snap !== null
                ? new LabIndicatorResult($snap->numerator, $snap->denominator, $snap->result === null ? null : (float) $snap->result, (float) $snap->target_value, $snap->outcome,
                    (string) ($snap->details['note'] ?? ''), $snap->details['rows'] ?? [], $snap->details['warnings'] ?? [])
                : ($live[$indicator->id] ?? null);

            return ['indicator' => $indicator, 'result' => $result];
        });

        $traced = $rows->first(fn (array $row) => $row['indicator']->code === $this->trace);

        return view('livewire.lab.quality.indicator-index', [
            'term' => $term,
            'terms' => AcademicTerm::query()->orderByDesc('starts_on')->get(),
            'rows' => $rows,
            'snapshot' => $snapshots->first(),
            'traced' => $traced,
            'actions' => $term ? LabActionPlan::query()->where('academic_term_id', $term->id)->where('source_type', 'indicator')->get(['id', 'number', 'status', 'source_id'])->groupBy('source_id') : collect(),
            'until' => $term ? (new LabIndicatorCalculator($term))->until() : null,
            ...$this->actionFormData(),
        ]);
    }
}
