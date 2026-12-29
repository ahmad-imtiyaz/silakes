<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\DecideEmploymentEnding;
use App\Actions\Simulation\Hr\ProcessExitChecklist;
use App\Enums\EmploymentEndingKind;
use App\Enums\EmploymentEndingStatus;
use App\Enums\HrRequestStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\LeaveBalance;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu akhir masa kerja (AMK-), rancangan 19 G: ditetapkan atau ditolak Pimpinan; setelah ditetapkan, daftar
 * periksa keluar dikerjakan per butir (serah terima oleh Kepala Unit, butir lain Bagian SDM; penyelesaian hak
 * membekukan sisa cuti dan menunggu lembur disetujui masuk rekap), lalu surat keterangan kerja (SKK-) terbit.
 */
class EmploymentEndingShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $endingId;

    /** @var array<string, string> */
    public array $notes = [];

    public string $handoverEmployee = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, int $ending): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');
        HrAccess::applyDueChanges();

        $this->endingId = SimEmploymentEnding::query()->findOrFail($ending)->id;
    }

    private function ending(): SimEmploymentEnding
    {
        return SimEmploymentEnding::query()->with([
            'employee.serviceUnit', 'handoverEmployee',
            'releasedShifts' => fn ($q) => $q->with(['shiftType', 'serviceUnit', 'replacement.employee'])->orderBy('shift_date')->orderBy('id'),
            'preparer:id,name', 'decider:id,name', 'completer:id,name',
        ])->findOrFail($this->endingId);
    }

    public function completeItem(string $key, ProcessExitChecklist $process): void
    {
        $this->validate([
            "notes.{$key}" => ['nullable', 'string', 'max:500'],
            'handoverEmployee' => ['nullable', 'integer'],
        ], [], ["notes.{$key}" => 'catatan', 'handoverEmployee' => 'penerima serah terima']);

        if ($this->attempt(fn () => $process->complete($this->ending(), $key, [
            'note' => $this->notes[$key] ?? null,
            'handover_employee_id' => $this->handoverEmployee,
        ])) instanceof SimEmploymentEnding) {
            unset($this->notes[$key]);
            Flux::toast('Butir daftar periksa selesai.', variant: 'success');
        }
    }

    public function finish(ProcessExitChecklist $process): void
    {
        $ending = $this->attempt(fn () => $process->finish($this->ending()));
        if ($ending instanceof SimEmploymentEnding) {
            Flux::toast("Surat keterangan kerja {$ending->certificate_number} terbit.", variant: 'success');
        }
    }

    public function openDecision(string $modal): void
    {
        if (! in_array($modal, ['establish-ending', 'reject-ending'], true)) {
            return;
        }

        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($modal)->show();
    }

    public function establish(DecideEmploymentEnding $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $ending = $this->attempt(fn () => $decide->establish($this->ending(), $this->decisionNote));
        if ($ending instanceof SimEmploymentEnding) {
            Flux::modal('establish-ending')->close();
            Flux::toast("Akhir masa kerja ditetapkan. {$ending->released_shifts} penugasan sesudah hari kerja terakhir menjadi perlu pengganti.", variant: 'success');
        }
    }

    public function reject(DecideEmploymentEnding $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->ending(), $this->decisionNote)) instanceof SimEmploymentEnding) {
            Flux::modal('reject-ending')->close();
            Flux::toast('Akhir masa kerja ditolak.', variant: 'success');
        }
    }

    public function render(LeaveBalance $balance): View
    {
        $ending = $this->ending();
        $employee = $ending->employee;
        $hr = HrSettings::for($this->workspace);
        $settings = HrDevelopmentSettings::for($this->workspace);
        $established = $ending->status === EmploymentEndingStatus::Established;
        $checklist = collect((array) $ending->checklist);

        $canDo = fn (array $item) => $established && $item['done_at'] === null
            && HrAccess::allows($item['role'] === 'unit_head' ? SimAbility::ConfirmHandover : SimAbility::ManageEmploymentChanges);

        return $this->simView('livewire.simulation.hr.employment-ending-show', $ending->ending_number, [
            'ending' => $ending,
            'employee' => $employee,
            'checklist' => $checklist->map(fn (array $item) => $item + ['can' => $canDo($item)])->all(),
            'doers' => User::query()->whereIn('id', $checklist->pluck('done_by')->filter()->unique())->pluck('name', 'id'),
            'receivers' => $checklist->contains(fn (array $item) => $item['key'] === 'handover' && $canDo($item))
                ? SimEmployee::query()->where('is_active', true)->where('sim_service_unit_id', $employee->sim_service_unit_id)->whereKeyNot($employee->id)->orderBy('employee_number')->get()
                : collect(),
            'leaveRemaining' => $ending->leave_balance_days !== null ? (float) $ending->leave_balance_days : $balance->remaining($employee, $ending->last_working_day->year, $hr),
            'leaveFrozen' => $ending->leave_balance_days !== null,
            'pendingOvertime' => SimOvertimeRequest::query()->where('sim_employee_id', $employee->id)
                ->where('status', HrRequestStatus::Approved->value)->whereNull('sim_overtime_recap_id')
                ->orderBy('overtime_number')->get(),
            'shortNotice' => $ending->kind === EmploymentEndingKind::Resignation && $ending->noticeDays() < $settings->resignationNoticeDays,
            'minimumNotice' => $settings->resignationNoticeDays,
            'allDone' => $checklist->isNotEmpty() && $checklist->every(fn (array $item) => $item['done_at'] !== null),
            'canFinish' => $established && HrAccess::allows(SimAbility::ManageEmploymentChanges),
            'canDecide' => $ending->status === EmploymentEndingStatus::Submitted && HrAccess::allows(SimAbility::ApproveHrDecisions),
            'canOpenSchedule' => HrAccess::canOpenSchedule(),
            'canOpenAttendance' => HrAccess::canOpenAttendance(),
            'nextStep' => match ($ending->status) {
                EmploymentEndingStatus::Submitted => 'Pimpinan menetapkan atau menolak. Saat ditetapkan, penugasan sesudah hari kerja terakhir menjadi perlu pengganti dan cuti sesudahnya dibatalkan.',
                EmploymentEndingStatus::Established => 'Kerjakan daftar periksa keluar. Setelah semua butir selesai, Bagian SDM menerbitkan surat keterangan kerja.',
                EmploymentEndingStatus::Completed => 'Selesai. Pegawai nonaktif mulai '.$ending->last_working_day->copy()->addDay()->translatedFormat('d M Y').'.',
                EmploymentEndingStatus::Rejected => 'Ditolak Pimpinan.',
            },
        ]);
    }
}
