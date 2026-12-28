<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\AddActivityParticipants;
use App\Actions\Simulation\Puskesmas\DeleteActivityParticipant;
use App\Actions\Simulation\Puskesmas\DeleteProgramActivity;
use App\Actions\Simulation\Puskesmas\SaveActivityParticipant;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Puskesmas\Concerns\ManagesActivityForm;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramTarget;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\ActivityRegister;
use App\Simulation\Puskesmas\ActivityTrace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail satu kegiatan program: keterangan, peserta fiktif (sasaran ber-pengenal atau nama saja, dilayani,
 * hasil, rujukan, tindak lanjut), dan penelusuran RUK → RPK → kegiatan → laporan → evaluasi (uji penerimaan
 * dokumen Bu Arum U-06: "Satu kegiatan dapat ditelusuri dari rencana sampai laporan").
 *
 * @property-read SimProgramActivity $activity
 */
class ActivityShow extends Component
{
    use InteractsWithSimulation;
    use ManagesActivityForm;

    #[Locked]
    public int $activityId;

    /** @var list<string> */
    public array $picked = [];

    public bool $allRegions = false;

    public string $pickSearch = '';

    // Formulir peserta
    #[Locked]
    public ?int $participantId = null;

    public string $pTarget = '';

    public string $pName = '';

    public bool $pServed = true;

    public string $pResult = '';

    public bool $pReferred = false;

    public string $pDestination = '';

    public string $pFollowUp = '';

    public function mount(SimWorkspace $workspace, int $activity): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        $this->activityId = SimProgramActivity::query()->findOrFail($activity)->id;
    }

    #[Computed]
    public function activity(): SimProgramActivity
    {
        return SimProgramActivity::query()->with(['program', 'planLine.plan', 'region', 'networkUnit', 'serviceUnit', 'executor', 'recorder:id,name'])->findOrFail($this->activityId);
    }

    public function openAddParticipants(): void
    {
        if (! PuskesmasAccess::allows(SimAbility::RecordProgramActivities)) {
            return;
        }

        $this->resetValidation();
        $this->picked = [];
        $this->pickSearch = '';
        $this->allRegions = $this->activity->sim_region_id === null;

        Flux::modal('participants-add')->show();
    }

    public function addParticipants(AddActivityParticipants $add): void
    {
        $count = $this->attempt(fn () => $add->handle($this->activity, array_map('intval', $this->picked)));

        if (is_int($count)) {
            Flux::modal('participants-add')->close();
            Flux::toast("{$count} peserta ditambahkan.", variant: 'success');
            $this->picked = [];
        }
    }

    public function openParticipant(?int $participant = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::RecordProgramActivities)) {
            return;
        }

        $model = $participant !== null ? SimActivityParticipant::query()->where('sim_program_activity_id', $this->activityId)->findOrFail($participant) : null;
        $this->resetValidation();
        $this->participantId = $model?->id;
        $this->pTarget = (string) ($model->sim_program_target_id ?? '');
        $this->pName = (string) $model?->participant_name;
        $this->pServed = $model->served ?? true;
        $this->pResult = (string) $model?->result_note;
        $this->pReferred = $model->referred ?? false;
        $this->pDestination = (string) $model?->referral_destination;
        $this->pFollowUp = (string) $model?->follow_up;

        Flux::modal('participant-form')->show();
    }

    public function saveParticipant(SaveActivityParticipant $save): void
    {
        $model = $this->participantId !== null ? SimActivityParticipant::query()->findOrFail($this->participantId) : null;

        $saved = $this->attempt(fn () => $save->handle($this->activity, [
            'sim_program_target_id' => $this->pTarget,
            'participant_name' => $this->pName,
            'served' => $this->pServed,
            'result_note' => $this->pResult,
            'referred' => $this->pReferred,
            'referral_destination' => $this->pDestination,
            'follow_up' => $this->pFollowUp,
        ], $model));

        if ($saved instanceof SimActivityParticipant) {
            Flux::modal('participant-form')->close();
            Flux::toast($model === null ? "Peserta {$saved->displayName()} ditambahkan." : "Peserta {$saved->displayName()} disimpan.", variant: 'success');
        }
    }

    public function deleteParticipant(int $participant, DeleteActivityParticipant $delete): void
    {
        $model = SimActivityParticipant::query()->where('sim_program_activity_id', $this->activityId)->findOrFail($participant);
        $this->attempt(fn () => $delete->handle($model), 'Peserta dihapus dari kegiatan.');
    }

    public function deleteActivity(DeleteProgramActivity $delete): void
    {
        $number = $this->activity->activity_number;
        $deleted = $this->attempt(function () use ($delete): bool {
            $delete->handle($this->activity);

            return true;
        });

        if ($deleted === true) {
            Flux::toast("Kegiatan {$number} dihapus.", variant: 'success');
            $this->redirectRoute('sim.puskesmas.activities', [$this->workspace], navigate: true);
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $activity = $this->activity;
        $program = $activity->program;
        $canRecord = PuskesmasAccess::allows(SimAbility::RecordProgramActivities);
        $participants = SimActivityParticipant::query()->with(['target.region', 'target.networkUnit', 'visit:id,visit_number'])
            ->where('sim_program_activity_id', $activity->id)->orderBy('id')->get();

        $data = [
            'activity' => $activity,
            'program' => $program,
            'participants' => $participants,
            'count' => ActivityRegister::counts($activity),
            'trace' => ActivityTrace::for($activity),
            'groupName' => PuskesmasSettings::for($this->workspace)->targetGroupName($program->target_group),
            'canRecord' => $canRecord,
        ];

        if ($canRecord) {
            $data += $this->activityFormOptions();
            $regionIds = $program->regionIds();
            $taken = $participants->pluck('sim_program_target_id')->filter()->all();
            $data['candidates'] = SimProgramTarget::query()->active()->with(['region', 'networkUnit'])
                ->where('target_group', $program->target_group)
                ->when($regionIds !== [], fn ($q) => $q->whereIn('sim_region_id', $regionIds))
                ->when(! $this->allRegions && $activity->sim_region_id !== null, fn ($q) => $q->where('sim_region_id', $activity->sim_region_id))
                ->when(! $this->allRegions && $activity->sim_network_unit_id !== null, fn ($q) => $q->where('sim_network_unit_id', $activity->sim_network_unit_id))
                ->when(trim($this->pickSearch) !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.trim($this->pickSearch).'%')->orWhere('target_number', 'like', '%'.trim($this->pickSearch).'%')))
                ->whereNotIn('id', $taken)->orderBy('target_number')->get();
            $data['formTargets'] = SimProgramTarget::query()->active()->where('target_group', $program->target_group)
                ->when($regionIds !== [], fn ($q) => $q->whereIn('sim_region_id', $regionIds))->orderBy('target_number')->get(['id', 'target_number', 'name']);
        }

        return $this->simView('livewire.simulation.puskesmas.activity-show', $activity->activity_number, $data);
    }
}
