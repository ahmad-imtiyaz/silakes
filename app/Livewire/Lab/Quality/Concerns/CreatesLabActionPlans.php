<?php

namespace App\Livewire\Lab\Quality\Concerns;

use App\Actions\Lab\Quality\SaveLabActionPlan;
use App\Enums\AppRole;
use App\Enums\LabActionSource;
use App\Lab\Quality\LabActionSources;
use App\Models\LabActionPlan;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

/**
 * Formulir RTL (Lampiran 4) bersama: dibuka dari indikator, survei, pemeliharaan, atau daftar RTL; juga dipakai
 * untuk mengubah RTL (menetapkan PIC & target waktu RTL otomatis dari audit). Modal: lab.quality._action-modal.
 */
trait CreatesLabActionPlans
{
    #[Locked]
    public ?int $aPlanId = null;

    #[Locked]
    public string $aSource = 'manual';

    #[Locked]
    public ?int $aSourceId = null;

    public string $aFinding = '';

    public string $aRisk = '';

    public string $aCorrectiveAction = '';

    public string $aPicId = '';

    public string $aDueOn = '';

    public function startActionPlan(string $source = 'manual', ?int $sourceId = null, string $finding = ''): void
    {
        $this->resetErrorBag();
        $this->aPlanId = null;
        $this->aSource = LabActionSource::tryFrom($source)?->value ?? LabActionSource::Manual->value;
        $this->aSourceId = $sourceId;
        $this->aFinding = $finding;
        $this->aRisk = '';
        $this->aCorrectiveAction = '';
        $this->aPicId = '';
        $this->aDueOn = today()->addDays(30)->toDateString();
        Flux::modal('lab-action-form')->show();
    }

    public function editActionPlan(int $id): void
    {
        $plan = LabActionPlan::query()->findOrFail($id);
        $this->resetErrorBag();
        $this->aPlanId = $plan->id;
        $this->aSource = $plan->source_type->value;
        $this->aSourceId = $plan->source_id;
        $this->aFinding = $plan->finding;
        $this->aRisk = (string) $plan->risk;
        $this->aCorrectiveAction = (string) $plan->corrective_action;
        $this->aPicId = (string) $plan->pic_id;
        $this->aDueOn = $plan->due_on?->toDateString() ?? today()->addDays(30)->toDateString();
        Flux::modal('lab-action-form')->show();
    }

    public function saveActionPlan(SaveLabActionPlan $save): void
    {
        $plan = $this->aPlanId !== null ? LabActionPlan::query()->findOrFail($this->aPlanId) : null;
        $saved = $this->attempt(fn () => $save->handle($plan, [
            'finding' => $this->aFinding,
            'risk' => $this->aRisk,
            'corrective_action' => $this->aCorrectiveAction,
            'pic_id' => $this->aPicId === '' ? null : (int) $this->aPicId,
            'due_on' => $this->aDueOn,
        ], $this->actor(), LabActionSource::from($this->aSource), $this->aSourceId), null, 'a');

        if ($saved !== null) {
            Flux::modal('lab-action-form')->close();
            Flux::toast(($plan ? 'RTL diperbarui: ' : 'RTL dibuat: ').$saved->number, variant: 'success');
        }
    }

    /**
     * @return array{actionSourceLabel: string|null, actionPicOptions: Collection<int, User>}
     */
    protected function actionFormData(): array
    {
        $source = LabActionSource::tryFrom($this->aSource) ?? LabActionSource::Manual;

        return [
            'actionSourceLabel' => $this->aPlanId !== null
                ? LabActionPlan::query()->whereKey($this->aPlanId)->value('source_label')
                : LabActionSources::label($source, $this->aSourceId),
            'actionPicOptions' => User::query()->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::KepalaLab->value, AppRole::Laboran->value, AppRole::Dosen->value]))
                ->with('roles:id,name')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
