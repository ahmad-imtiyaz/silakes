<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\DeleteFollowUpAction;
use App\Actions\Simulation\Puskesmas\FinalizeProgramEvaluation;
use App\Actions\Simulation\Puskesmas\SaveFollowUpAction;
use App\Actions\Simulation\Puskesmas\SaveProgramEvaluation;
use App\Actions\Simulation\Puskesmas\UpdateFollowUpStatus;
use App\Enums\FollowUpStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\EvaluationSheet;
use App\Simulation\Puskesmas\PuskesmasAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Lembar evaluasi satu indikator satu bulan: capaian vs target per desa, kendala, catatan lokakarya mini,
 * RTL (penanggung jawab, batas waktu, status), dan finalisasi (angka dibekukan). Status RTL tetap bisa
 * diperbarui setelah final karena pelaksanaannya berjalan sesudah evaluasi.
 *
 * @property-read SimProgramEvaluation $evaluation
 */
class EvaluationShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $evaluationId;

    public string $meetingOn = '';

    public string $meetingNotes = '';

    /** @var array<int|string, string> */
    public array $constraints = [];

    // Formulir RTL
    #[Locked]
    public ?int $actionId = null;

    public string $rRegion = '';

    public string $rProblem = '';

    public string $rAction = '';

    public string $rPic = '';

    public string $rDue = '';

    // Status RTL
    #[Locked]
    public ?int $statusActionId = null;

    public string $sStatus = 'in_progress';

    public string $sNote = '';

    public function mount(SimWorkspace $workspace, int $evaluation): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        $model = SimProgramEvaluation::query()->with('lines')->findOrFail($evaluation);
        $this->evaluationId = $model->id;
        $this->meetingOn = (string) $model->meeting_on?->toDateString();
        $this->meetingNotes = (string) $model->meeting_notes;
        foreach ($model->lines as $line) {
            $this->constraints[$line->sim_region_id] = (string) $line->constraints;
        }
    }

    #[Computed]
    public function evaluation(): SimProgramEvaluation
    {
        return SimProgramEvaluation::query()->with(['indicator.program', 'preparer:id,name', 'finalizer:id,name'])->findOrFail($this->evaluationId);
    }

    public function saveSheet(SaveProgramEvaluation $save): void
    {
        $this->attempt(fn () => $save->handle($this->evaluation, [
            'meeting_on' => $this->meetingOn,
            'meeting_notes' => $this->meetingNotes,
            'constraints' => $this->constraints,
        ]), 'Lembar evaluasi disimpan.');
        unset($this->evaluation);
    }

    public function openAction(?int $action = null, ?int $region = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManageProgramEvaluations)) {
            return;
        }

        $model = $action !== null ? SimFollowUpAction::query()->where('sim_program_evaluation_id', $this->evaluationId)->findOrFail($action) : null;
        $this->resetValidation();
        $this->actionId = $model?->id;
        $this->rRegion = (string) ($model->sim_region_id ?? $region ?? '');
        $this->rProblem = (string) ($model->problem ?? ($region !== null ? ($this->constraints[$region] ?? '') : ''));
        $this->rAction = (string) $model?->action;
        $this->rPic = (string) ($model->pic_employee_id ?? $this->evaluation->indicator->pic_employee_id ?? '');
        $this->rDue = (string) $model?->due_on->toDateString();

        Flux::modal('rtl-form')->show();
    }

    public function saveAction(SaveFollowUpAction $save): void
    {
        $model = $this->actionId !== null ? SimFollowUpAction::query()->findOrFail($this->actionId) : null;

        $saved = $this->attempt(fn () => $save->handle($this->evaluation, [
            'sim_region_id' => $this->rRegion,
            'problem' => $this->rProblem,
            'action' => $this->rAction,
            'pic_employee_id' => $this->rPic,
            'due_on' => $this->rDue,
        ], $model));

        if ($saved instanceof SimFollowUpAction) {
            Flux::modal('rtl-form')->close();
            Flux::toast($model === null ? "RTL {$saved->action_number} disusun." : "RTL {$saved->action_number} disimpan.", variant: 'success');
        }
    }

    public function deleteAction(int $action, DeleteFollowUpAction $delete): void
    {
        $model = SimFollowUpAction::query()->where('sim_program_evaluation_id', $this->evaluationId)->findOrFail($action);
        $this->attempt(fn () => $delete->handle($model), "RTL {$model->action_number} dihapus.");
    }

    public function openStatus(int $action): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManageProgramEvaluations)) {
            return;
        }

        $model = SimFollowUpAction::query()->where('sim_program_evaluation_id', $this->evaluationId)->findOrFail($action);
        $this->resetValidation();
        $this->statusActionId = $model->id;
        $this->sStatus = $model->status === FollowUpStatus::Planned ? FollowUpStatus::InProgress->value : $model->status->value;
        $this->sNote = (string) $model->status_note;

        Flux::modal('rtl-status')->show();
    }

    public function saveStatus(UpdateFollowUpStatus $update): void
    {
        $model = SimFollowUpAction::query()->findOrFail((int) $this->statusActionId);
        $status = FollowUpStatus::tryFrom($this->sStatus) ?? FollowUpStatus::Planned;

        $saved = $this->attempt(fn () => $update->handle($model, $status, $this->sNote));

        if ($saved instanceof SimFollowUpAction) {
            Flux::modal('rtl-status')->close();
            Flux::toast("Status {$saved->action_number}: {$saved->status->label()}.", variant: 'success');
        }
    }

    public function finalize(SaveProgramEvaluation $save, FinalizeProgramEvaluation $finalize): void
    {
        $evaluation = $this->evaluation;
        $this->attempt(function () use ($save, $finalize, $evaluation): SimProgramEvaluation {
            // Simpan isian yang belum disimpan lebih dulu agar yang difinalkan sama dengan yang terlihat.
            $save->handle($evaluation, ['meeting_on' => $this->meetingOn, 'meeting_notes' => $this->meetingNotes, 'constraints' => $this->constraints]);

            return $finalize->handle($evaluation->refresh());
        }, 'Lembar evaluasi difinalkan. Angka capaian dibekukan.');
        unset($this->evaluation);
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $evaluation = $this->evaluation;
        $canManage = PuskesmasAccess::allows(SimAbility::ManageProgramEvaluations);
        $sheet = EvaluationSheet::for($evaluation);

        $data = [
            'evaluation' => $evaluation,
            'indicator' => $evaluation->indicator,
            'sheet' => $sheet,
            'generalActions' => SimFollowUpAction::query()->with('pic')->where('sim_program_evaluation_id', $evaluation->id)->whereNull('sim_region_id')->orderBy('action_number')->get(),
            'isFinal' => $evaluation->isFinal(),
            'canManage' => $canManage,
        ];

        if ($canManage) {
            $data['formEmployees'] = SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get();
        }

        return $this->simView('livewire.simulation.puskesmas.evaluation-show', $evaluation->evaluation_number, $data);
    }
}
