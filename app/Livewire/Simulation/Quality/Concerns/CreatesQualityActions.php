<?php

namespace App\Livewire\Simulation\Quality\Concerns;

use App\Actions\Simulation\Quality\CreateQualityAction;
use App\Enums\QualityActionKind;
use App\Enums\QualityActionSource;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityUnit;
use App\Simulation\Quality\QualityActionSources;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Modal "Buat tindak lanjut" yang dipakai halaman U-04 mana pun (insiden, RCA, temuan audit, risiko, FMEA,
 * indikator, manual). Halaman memanggil startAction() dari method publik bernama jelas; view menyertakan
 * partial livewire.simulation.quality._action-modal.
 */
trait CreatesQualityActions
{
    #[Locked]
    public string $aSource = '';

    #[Locked]
    public ?int $aSourceId = null;

    public string $aKind = 'corrective';

    public string $aTitle = '';

    public string $aDescription = '';

    public string $aUnit = '';

    public string $aPic = '';

    public string $aDue = '';

    protected function startAction(QualityActionSource $type, ?int $sourceId = null, string $title = ''): void
    {
        if (! QualityActionSources::canCreate($type)) {
            Flux::toast('Peran Anda tidak membuat tindak lanjut dari sumber ini.', variant: 'danger');

            return;
        }

        $source = $this->attempt(fn () => QualityActionSources::resolveForCreate($type, $sourceId) ?? true);
        if ($source === null) {
            return;
        }

        $this->resetValidation();
        $this->aSource = $type->value;
        $this->aSourceId = $sourceId;
        $this->aKind = $type === QualityActionSource::Risk || $type === QualityActionSource::FmeaMode ? QualityActionKind::Preventive->value : QualityActionKind::Corrective->value;
        $this->aTitle = $title;
        $this->aDescription = '';
        $this->aUnit = (string) (QualityActionSources::defaultUnitId($source === true ? null : $source) ?? '');
        $this->aPic = '';
        $this->aDue = today()->addDays(14)->toDateString();
        Flux::modal('quality-action-form')->show();
    }

    public function saveAction(CreateQualityAction $create): void
    {
        $type = QualityActionSource::tryFrom($this->aSource);
        if ($type === null) {
            return;
        }

        $action = $this->attempt(fn () => $create->handle($type, $this->aSourceId, [
            'kind' => $this->aKind,
            'title' => $this->aTitle,
            'description' => $this->aDescription,
            'unit_id' => $this->aUnit,
            'pic_id' => $this->aPic,
            'due_on' => $this->aDue,
        ]));

        if ($action instanceof SimQualityAction) {
            Flux::modal('quality-action-form')->close();
            Flux::toast("{$action->title} · PJ {$action->pic?->name} · tenggat {$action->due_on->translatedFormat('d M Y')}", heading: "Tindak lanjut {$action->action_number} dibuat", variant: 'success');
        }
    }

    /**
     * Data modal untuk view.
     *
     * @return array<string, mixed>
     */
    protected function actionFormData(): array
    {
        return [
            'actionSource' => QualityActionSource::tryFrom($this->aSource),
            'actionUnits' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
            'actionEmployees' => SimEmployee::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'position']),
            'actionKinds' => QualityActionKind::cases(),
        ];
    }
}
