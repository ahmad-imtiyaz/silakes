<?php

namespace App\Livewire\Simulation\Puskesmas\Concerns;

use App\Actions\Simulation\Puskesmas\SaveProgramActivity;
use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Puskesmas\PuskesmasAccess;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Formulir "Catat kegiatan" (dalam/luar gedung, baris RPK yang dilaksanakan, tempat, pelaksana, hasil, tindak
 * lanjut). Dipakai di register kegiatan (catat baru) dan detail kegiatan (ubah).
 */
trait ManagesActivityForm
{
    #[Locked]
    public ?int $editActivityId = null;

    public string $aProgram = '';

    public string $aKind = '';

    public string $aSetting = 'outside';

    public string $aHeldOn = '';

    public string $aPlanLine = '';

    public string $aRegion = '';

    public string $aNetwork = '';

    public string $aUnit = '';

    public string $aExecutor = '';

    public string $aResult = '';

    public string $aFollowUp = '';

    public function openActivityForm(?int $activity = null, ?int $planLine = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::RecordProgramActivities)) {
            return;
        }

        $model = $activity !== null ? SimProgramActivity::query()->findOrFail($activity) : null;
        $this->resetValidation();
        $this->editActivityId = $model?->id;
        $this->aProgram = (string) ($model->sim_program_id ?? SimProgram::query()->where('is_active', true)->orderBy('code')->value('id'));
        $this->aKind = (string) $model?->activity_kind;
        $this->aSetting = $model?->setting->value ?? 'outside';
        $this->aHeldOn = $model?->held_on->toDateString() ?? now()->toDateString();
        $this->aPlanLine = (string) ($model->sim_activity_plan_line_id ?? '');
        $this->aRegion = (string) ($model->sim_region_id ?? '');
        $this->aNetwork = (string) ($model->sim_network_unit_id ?? '');
        $this->aUnit = (string) ($model->sim_service_unit_id ?? '');
        $this->aExecutor = (string) ($model->executor_employee_id ?? '');
        $this->aResult = (string) $model?->result_summary;
        $this->aFollowUp = (string) $model?->follow_up;

        if ($model === null) {
            $this->defaultKind();
            if ($planLine !== null) {
                $this->aPlanLine = (string) $planLine;
                $this->updatedAPlanLine();
            }
        }

        Flux::modal('activity-form')->show();
    }

    public function updatedAProgram(): void
    {
        $this->aKind = '';
        $this->aPlanLine = '';
        $this->defaultKind();
    }

    public function updatedARegion(): void
    {
        $this->aNetwork = '';
    }

    /** Baris RPK dipilih: jenis, desa, jejaring, pelaksana, dan tanggal diambil dari baris itu. */
    public function updatedAPlanLine(): void
    {
        $line = ctype_digit($this->aPlanLine) ? SimActivityPlanLine::query()->with('plan')->find((int) $this->aPlanLine) : null;
        if ($line === null) {
            return;
        }

        $this->aProgram = (string) $line->plan?->sim_program_id;
        $this->aKind = $line->activity_kind;
        $this->aRegion = (string) ($line->sim_region_id ?? '');
        $this->aNetwork = (string) ($line->sim_network_unit_id ?? '');
        $this->aExecutor = (string) ($line->executor_employee_id ?? $this->aExecutor);
        $this->aSetting = $line->sim_network_unit_id !== null || $line->sim_region_id !== null ? 'outside' : $this->aSetting;
        if ($line->planned_on !== null && ! $line->planned_on->isFuture()) {
            $this->aHeldOn = $line->planned_on->toDateString();
        }
    }

    public function saveActivity(SaveProgramActivity $save): void
    {
        $model = $this->editActivityId !== null ? SimProgramActivity::query()->findOrFail($this->editActivityId) : null;

        $saved = $this->attempt(fn () => $save->handle([
            'sim_program_id' => $this->aProgram,
            'activity_kind' => $this->aKind,
            'setting' => $this->aSetting,
            'held_on' => $this->aHeldOn,
            'sim_activity_plan_line_id' => $this->aPlanLine,
            'sim_region_id' => $this->aRegion,
            'sim_network_unit_id' => $this->aNetwork,
            'sim_service_unit_id' => $this->aUnit,
            'executor_employee_id' => $this->aExecutor,
            'result_summary' => $this->aResult,
            'follow_up' => $this->aFollowUp,
        ], $model));

        if ($saved instanceof SimProgramActivity) {
            Flux::modal('activity-form')->close();

            if ($model === null) {
                Flux::toast("Kegiatan {$saved->activity_number} dicatat. Tambahkan pesertanya.", variant: 'success');
                $this->redirectRoute('sim.puskesmas.activity', [$this->workspace, $saved->id], navigate: true);

                return;
            }

            Flux::toast("Kegiatan {$saved->activity_number} disimpan.", variant: 'success');
        }
    }

    private function defaultKind(): void
    {
        $program = ctype_digit($this->aProgram) ? SimProgram::query()->find((int) $this->aProgram) : null;
        if ($this->aKind === '' && $program !== null) {
            $this->aKind = (string) ($program->activity_kinds[0]['code'] ?? '');
        }
    }

    /**
     * Pilihan formulir kegiatan (hanya dihitung untuk peran yang boleh mencatat).
     *
     * @return array<string, mixed>
     */
    protected function activityFormOptions(): array
    {
        $program = ctype_digit($this->aProgram) ? SimProgram::query()->find((int) $this->aProgram) : null;
        $regionIds = $program?->regionIds() ?? [];
        $used = SimProgramActivity::query()->whereNotNull('sim_activity_plan_line_id')
            ->when($this->editActivityId !== null, fn ($q) => $q->whereKeyNot($this->editActivityId))->pluck('sim_activity_plan_line_id');

        return [
            'aPrograms' => SimProgram::query()->where('is_active', true)->orderBy('code')->get(),
            'aProgramModel' => $program,
            'aPlanLines' => $program === null ? collect() : SimActivityPlanLine::query()->with('plan')
                ->whereHas('plan', fn ($q) => $q->where('type', ActivityPlanType::Rpk->value)->where('status', ActivityPlanStatus::Approved->value)->where('sim_program_id', $program->id))
                ->whereNotIn('id', $used)->orderBy('planned_on')->get(),
            'aRegions' => SimRegion::query()->when($regionIds !== [], fn ($q) => $q->whereIn('id', $regionIds))->orderBy('code')->get(),
            'aNetworks' => SimNetworkUnit::query()->where('is_active', true)->when(ctype_digit($this->aRegion), fn ($q) => $q->where('sim_region_id', (int) $this->aRegion), fn ($q) => $q->whereRaw('1 = 0'))->orderBy('code')->get(),
            'aUnits' => SimServiceUnit::query()->orderBy('code')->get(),
            'aEmployees' => SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get(),
        ];
    }
}
