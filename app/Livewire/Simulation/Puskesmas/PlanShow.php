<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\BuildRpkFromRuk;
use App\Actions\Simulation\Puskesmas\DecideActivityPlan;
use App\Actions\Simulation\Puskesmas\DeleteActivityPlanLine;
use App\Actions\Simulation\Puskesmas\SaveActivityPlan;
use App\Actions\Simulation\Puskesmas\SaveActivityPlanLine;
use App\Actions\Simulation\Puskesmas\SubmitActivityPlan;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimRegion;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail satu RUK atau RPK: baris kegiatan (jenis, tujuan, target, lokasi, waktu, pelaksana, biaya), ajukan,
 * putusan Kepala Puskesmas, dan "Susun RPK dari RUK". Untuk RPK ditampilkan juga realisasi tiap baris.
 *
 * @property-read SimActivityPlan $plan
 */
class PlanShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $planId;

    public string $notes = '';

    // Formulir baris
    #[Locked]
    public ?int $lineId = null;

    public string $lKind = '';

    public string $lName = '';

    public string $lObjective = '';

    public string $lTargetValue = '';

    public string $lTargetUnit = '';

    public string $lRegion = '';

    public string $lNetwork = '';

    public string $lLocation = '';

    /** @var list<string> */
    public array $lMonths = [];

    public string $lDate = '';

    public string $lRukLine = '';

    public string $lExecutor = '';

    public string $lCost = '';

    public string $lNotes = '';

    // Putusan
    public bool $decisionApprove = true;

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, int $plan): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        $this->planId = SimActivityPlan::query()->findOrFail($plan)->id;
        $this->notes = (string) $this->plan->notes;
    }

    #[Computed]
    public function plan(): SimActivityPlan
    {
        return SimActivityPlan::query()->with(['program', 'sourcePlan', 'preparer:id,name', 'decider:id,name'])->findOrFail($this->planId);
    }

    public function saveNotes(SaveActivityPlan $save): void
    {
        $this->attempt(fn () => $save->handle(['notes' => $this->notes], $this->plan), 'Catatan rencana disimpan.');
        unset($this->plan);
    }

    public function openLine(?int $line = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManageActivityPlans)) {
            return;
        }

        $model = $line !== null ? SimActivityPlanLine::query()->where('sim_activity_plan_id', $this->planId)->findOrFail($line) : null;
        $kinds = $this->plan->program->activity_kinds;

        $this->resetValidation();
        $this->lineId = $model?->id;
        $this->lKind = $model->activity_kind ?? (string) ($kinds[0]['code'] ?? '');
        $this->lName = (string) $model?->name;
        $this->lObjective = (string) $model?->objective;
        $this->lTargetValue = $model !== null ? (string) (float) $model->target_value : '';
        $this->lTargetUnit = (string) $model?->target_unit;
        $this->lRegion = (string) ($model->sim_region_id ?? '');
        $this->lNetwork = (string) ($model->sim_network_unit_id ?? '');
        $this->lLocation = (string) $model?->location;
        $this->lMonths = array_map('strval', $model->planned_months ?? []);
        $this->lDate = (string) $model?->planned_on?->toDateString();
        $this->lRukLine = (string) ($model->ruk_line_id ?? '');
        $this->lExecutor = (string) ($model->executor_employee_id ?? '');
        $this->lCost = $model !== null ? angka($model->cost_estimate, 0) : '';
        $this->lNotes = (string) $model?->notes;

        Flux::modal('plan-line')->show();
    }

    public function updatedLRegion(): void
    {
        $this->lNetwork = '';
    }

    /** Baris RUK asal dipilih: isi formulir dari baris itu (masih bisa diubah). */
    public function updatedLRukLine(): void
    {
        $source = ctype_digit($this->lRukLine) ? SimActivityPlanLine::query()->where('sim_activity_plan_id', (int) $this->plan->source_plan_id)->find((int) $this->lRukLine) : null;
        if ($source === null || $this->lineId !== null) {
            return;
        }

        $this->lKind = $source->activity_kind;
        $this->lName = $source->name;
        $this->lObjective = (string) $source->objective;
        $this->lTargetUnit = $source->target_unit;
        $this->lRegion = (string) ($source->sim_region_id ?? '');
        $this->lNetwork = (string) ($source->sim_network_unit_id ?? '');
        $this->lLocation = (string) $source->location;
        $this->lExecutor = (string) ($source->executor_employee_id ?? '');
    }

    public function saveLine(SaveActivityPlanLine $save): void
    {
        $line = $this->lineId !== null ? SimActivityPlanLine::query()->findOrFail($this->lineId) : null;

        $saved = $this->attempt(fn () => $save->handle($this->plan, [
            'activity_kind' => $this->lKind,
            'name' => $this->lName,
            'objective' => $this->lObjective,
            'target_value' => str_replace(',', '.', trim($this->lTargetValue)),
            'target_unit' => $this->lTargetUnit,
            'sim_region_id' => $this->lRegion,
            'sim_network_unit_id' => $this->lNetwork,
            'location' => $this->lLocation,
            'planned_months' => $this->lMonths,
            'planned_on' => $this->lDate,
            'ruk_line_id' => $this->lRukLine,
            'executor_employee_id' => $this->lExecutor,
            'cost_estimate' => $this->lCost,
            'notes' => $this->lNotes,
        ], $line));

        if ($saved instanceof SimActivityPlanLine) {
            Flux::modal('plan-line')->close();
            Flux::toast($line === null ? 'Baris kegiatan ditambahkan.' : 'Baris kegiatan disimpan.', variant: 'success');
        }
    }

    public function deleteLine(int $line, DeleteActivityPlanLine $delete): void
    {
        $model = SimActivityPlanLine::query()->where('sim_activity_plan_id', $this->planId)->findOrFail($line);
        $this->attempt(fn () => $delete->handle($model), 'Baris kegiatan dihapus.');
    }

    public function submit(SubmitActivityPlan $submit): void
    {
        $this->attempt(fn () => $submit->handle($this->plan), 'Rencana diajukan ke Kepala Puskesmas.');
        unset($this->plan);
    }

    public function openDecision(bool $approve): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ApproveActivityPlans)) {
            return;
        }

        $this->resetValidation();
        $this->decisionApprove = $approve;
        $this->decisionNote = '';

        Flux::modal('plan-decision')->show();
    }

    public function decide(DecideActivityPlan $decide): void
    {
        $plan = $this->plan;
        $done = $this->attempt(fn () => $decide->handle($plan, $this->decisionApprove, $this->decisionNote));

        if ($done instanceof SimActivityPlan) {
            Flux::modal('plan-decision')->close();
            Flux::toast($this->decisionApprove ? "{$plan->plan_number} disetujui." : "{$plan->plan_number} dikembalikan untuk diperbaiki.", variant: 'success');
        }

        unset($this->plan);
    }

    public function buildRpk(BuildRpkFromRuk $build): void
    {
        $rpk = $this->attempt(fn () => $build->handle($this->plan));

        if ($rpk instanceof SimActivityPlan) {
            Flux::toast("{$rpk->plan_number} disusun. Isi tanggal pelaksanaan setiap baris, lalu ajukan.", variant: 'success');
            $this->redirectRoute('sim.puskesmas.plan', [$this->workspace, $rpk->id], navigate: true);
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $plan = $this->plan;
        $program = $plan->program;
        $isRpk = $plan->type === ActivityPlanType::Rpk;
        $canManage = PuskesmasAccess::allows(SimAbility::ManageActivityPlans);
        $lines = SimActivityPlanLine::query()->with(['region', 'networkUnit', 'executor', 'rukLine'])->where('sim_activity_plan_id', $plan->id)->orderBy('position')->get();

        $data = [
            'plan' => $plan,
            'program' => $program,
            'isRpk' => $isRpk,
            'lines' => $lines,
            'editable' => $plan->status->isEditable(),
            'canManage' => $canManage,
            'canApprove' => PuskesmasAccess::allows(SimAbility::ApproveActivityPlans),
            'realized' => $isRpk ? SimProgramActivity::query()->whereIn('sim_activity_plan_line_id', $lines->modelKeys())->get()->keyBy('sim_activity_plan_line_id') : collect(),
            'derived' => $isRpk ? null : SimActivityPlan::query()->where('source_plan_id', $plan->id)->first(),
            'undated' => $isRpk ? $lines->whereNull('planned_on')->count() : 0,
            'regions' => SimRegion::query()->pluck('name', 'id'),
        ];

        if ($canManage && $plan->status->isEditable()) {
            $regionIds = $program->regionIds();
            $data += [
                'formRegions' => SimRegion::query()->when($regionIds !== [], fn ($q) => $q->whereIn('id', $regionIds))->orderBy('code')->get(),
                'formNetworks' => SimNetworkUnit::query()->where('is_active', true)->when(ctype_digit($this->lRegion), fn ($q) => $q->where('sim_region_id', (int) $this->lRegion), fn ($q) => $q->whereRaw('1 = 0'))->orderBy('code')->get(),
                'formEmployees' => SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get(),
                'rukLines' => $isRpk && $plan->source_plan_id !== null ? SimActivityPlanLine::query()->where('sim_activity_plan_id', $plan->source_plan_id)->orderBy('position')->get() : collect(),
            ];
        }

        return $this->simView('livewire.simulation.puskesmas.plan-show', $plan->plan_number, $data);
    }
}
