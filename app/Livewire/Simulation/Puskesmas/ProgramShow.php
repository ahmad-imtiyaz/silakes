<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\SaveProgramIndicator;
use App\Enums\DenominatorSource;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Puskesmas\Concerns\ManagesProgramForm;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimRegion;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail profil program dan kamus indikatornya (keluaran U-06 "Profil program dan kamus indikator").
 */
class ProgramShow extends Component
{
    use InteractsWithSimulation;
    use ManagesProgramForm;

    #[Locked]
    public int $programId;

    #[Locked]
    public ?int $editIndicatorId = null;

    public string $iCode = '';

    public string $iName = '';

    public string $iDefinition = '';

    public string $iNumerator = '';

    public string $iDenominator = '';

    public string $iSource = 'registered';

    /** @var list<string> */
    public array $iKinds = [];

    public string $iTarget = '';

    public string $iVerification = '';

    public string $iPic = '';

    public bool $iActive = true;

    public function mount(SimWorkspace $workspace, int $program): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();
        $this->programId = SimProgram::query()->findOrFail($program)->id;
    }

    public function openIndicatorForm(?int $indicator = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePrograms)) {
            return;
        }

        $program = SimProgram::query()->findOrFail($this->programId);
        $model = $indicator !== null ? $program->indicators()->findOrFail($indicator) : null;
        $this->resetValidation();
        $this->editIndicatorId = $model?->id;
        $this->iCode = (string) $model?->code;
        $this->iName = (string) $model?->name;
        $this->iDefinition = (string) $model?->definition;
        $this->iNumerator = (string) $model?->numerator_definition;
        $this->iDenominator = (string) $model?->denominator_definition;
        $this->iSource = $model?->denominator_source->value ?? DenominatorSource::Registered->value;
        $this->iKinds = $model->counted_kinds ?? array_slice(array_column($program->activity_kinds, 'code'), 0, 1);
        $this->iTarget = $model !== null ? angka($model->target_percent) : '';
        $this->iVerification = (string) $model?->verification_source;
        $this->iPic = (string) ($model->pic_employee_id ?? $program->pic_employee_id);
        $this->iActive = $model->is_active ?? true;

        Flux::modal('indicator-form')->show();
    }

    public function saveIndicator(SaveProgramIndicator $save): void
    {
        $program = SimProgram::query()->findOrFail($this->programId);
        $model = $this->editIndicatorId !== null ? $program->indicators()->findOrFail($this->editIndicatorId) : null;

        $saved = $this->attempt(fn () => $save->handle($program, [
            'code' => $this->iCode,
            'name' => $this->iName,
            'definition' => $this->iDefinition,
            'numerator_definition' => $this->iNumerator,
            'denominator_definition' => $this->iDenominator,
            'denominator_source' => $this->iSource,
            'counted_kinds' => $this->iKinds,
            'target_percent' => str_replace(',', '.', $this->iTarget),
            'verification_source' => $this->iVerification,
            'pic_employee_id' => $this->iPic,
            'is_active' => $model === null ? true : $this->iActive,
        ], $model));

        if ($saved instanceof SimProgramIndicator) {
            Flux::modal('indicator-form')->close();
            Flux::toast($model === null ? "Indikator {$saved->code} ditambahkan ke kamus." : "Indikator {$saved->code} disimpan.", variant: 'success');
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $program = SimProgram::query()->with(['pic', 'indicators.pic'])->withCount('activities')->findOrFail($this->programId);

        return $this->simView('livewire.simulation.puskesmas.program-show', $program->code.' '.$program->name, [
            'program' => $program,
            'regions' => SimRegion::query()->orderBy('code')->pluck('name', 'id'),
            'settings' => PuskesmasSettings::for($this->workspace),
            'denominatorSources' => DenominatorSource::cases(),
            ...$this->programFormOptions(),
        ]);
    }
}
