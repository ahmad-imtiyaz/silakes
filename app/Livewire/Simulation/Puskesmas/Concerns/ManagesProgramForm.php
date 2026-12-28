<?php

namespace App\Livewire\Simulation\Puskesmas\Concerns;

use App\Actions\Simulation\Puskesmas\SaveProgram;
use App\Enums\SimAbility;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimRegion;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Formulir profil program (Penanggung Jawab Program), dipakai di daftar program dan detail program.
 * Partial: livewire.simulation.puskesmas.partials.program-form.
 */
trait ManagesProgramForm
{
    #[Locked]
    public ?int $editProgramId = null;

    public string $prCode = '';

    public string $prName = '';

    public string $prCluster = '';

    public string $prProblem = '';

    public string $prGroup = '';

    /** @var list<string> */
    public array $prRegions = [];

    /** @var list<array{code: string, name: string}> */
    public array $prKinds = [];

    public string $prPic = '';

    public bool $prActive = true;

    public function openProgramForm(?int $program = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePrograms)) {
            return;
        }

        $model = $program !== null ? SimProgram::query()->findOrFail($program) : null;
        $this->resetValidation();
        $this->editProgramId = $model?->id;
        $this->prCode = (string) $model?->code;
        $this->prName = (string) $model?->name;
        $this->prCluster = (string) $model?->cluster;
        $this->prProblem = (string) $model?->priority_problem;
        $this->prGroup = $model->target_group ?? (string) array_key_first(PuskesmasSettings::for($this->workspace)->targetGroups);
        $this->prRegions = array_map('strval', $model?->regionIds() ?? []);
        $this->prKinds = $model !== null ? $model->activity_kinds : [['code' => '', 'name' => '']];
        $this->prPic = (string) $model?->pic_employee_id;
        $this->prActive = $model->is_active ?? true;

        Flux::modal('program-form')->show();
    }

    public function addProgramKind(): void
    {
        $this->prKinds[] = ['code' => '', 'name' => ''];
    }

    public function removeProgramKind(int $index): void
    {
        $this->prKinds = array_values(array_filter($this->prKinds, fn (int $key) => $key !== $index, ARRAY_FILTER_USE_KEY));
    }

    public function saveProgram(SaveProgram $save): void
    {
        $model = $this->editProgramId !== null ? SimProgram::query()->findOrFail($this->editProgramId) : null;

        $saved = $this->attempt(fn () => $save->handle([
            'code' => $this->prCode,
            'name' => $this->prName,
            'cluster' => $this->prCluster,
            'priority_problem' => $this->prProblem,
            'target_group' => $this->prGroup,
            'region_ids' => $this->prRegions,
            'activity_kinds' => $this->prKinds,
            'pic_employee_id' => $this->prPic,
            'is_active' => $model === null ? true : $this->prActive,
        ], $model));

        if ($saved instanceof SimProgram) {
            Flux::modal('program-form')->close();
            Flux::toast($model === null ? "Program {$saved->code} disusun." : "Profil program {$saved->code} disimpan.", variant: 'success');
            if ($model === null) {
                $this->redirectRoute('sim.puskesmas.program', [$this->workspace, $saved->id], navigate: true);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function programFormOptions(): array
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePrograms)) {
            return ['canManagePrograms' => false];
        }

        $settings = PuskesmasSettings::for($this->workspace);

        return [
            'canManagePrograms' => true,
            'formClusters' => $settings->clusters,
            'formGroups' => $settings->targetGroups,
            'formRegions' => SimRegion::query()->orderBy('code')->get(),
            'formEmployees' => SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get(),
        ];
    }
}
