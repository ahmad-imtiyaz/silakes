<?php

namespace App\Livewire\Simulation\Hr\Concerns;

use App\Actions\Simulation\Hr\DecideLeaveRequest;
use App\Actions\Simulation\Hr\SubmitLeaveRequest;
use App\Enums\LeaveType;
use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimShift;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\LeaveBalance;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

/**
 * Pengajuan cuti (Pegawai, atas nama pegawai fiktif yang dipilih) dan keputusannya (Kepala Unit).
 * Partial: livewire.simulation.hr.partials.leave-forms.
 */
trait ManagesLeaveRequests
{
    public string $leaveEmployee = '';

    public string $leaveType = 'annual';

    public string $leaveStart = '';

    public string $leaveEnd = '';

    public string $leaveReason = '';

    #[Locked]
    public ?int $decideLeaveId = null;

    public string $leaveDecisionNote = '';

    public function openLeaveForm(): void
    {
        if (! HrAccess::allows(SimAbility::RequestLeave)) {
            return;
        }

        $this->resetValidation();
        $this->leaveEmployee = '';
        $this->leaveType = LeaveType::Annual->value;
        $this->leaveStart = now()->addDay()->toDateString();
        $this->leaveEnd = now()->addDay()->toDateString();
        $this->leaveReason = '';

        Flux::modal('leave-form')->show();
    }

    public function submitLeave(SubmitLeaveRequest $submit): void
    {
        $this->validate([
            'leaveEmployee' => ['required', 'integer'],
            'leaveType' => ['required', 'string'],
            'leaveStart' => ['required', 'date_format:Y-m-d'],
            'leaveEnd' => ['required', 'date_format:Y-m-d'],
            'leaveReason' => ['required', 'string', 'max:500'],
        ], [], ['leaveEmployee' => 'pegawai', 'leaveType' => 'jenis cuti', 'leaveStart' => 'tanggal mulai', 'leaveEnd' => 'tanggal selesai', 'leaveReason' => 'alasan cuti']);

        $leave = $this->attempt(fn () => $submit->handle([
            'employee' => (int) $this->leaveEmployee,
            'leave_type' => $this->leaveType,
            'start_date' => $this->leaveStart,
            'end_date' => $this->leaveEnd,
            'reason' => $this->leaveReason,
        ]));

        if ($leave instanceof SimLeaveRequest) {
            Flux::modal('leave-form')->close();
            Flux::toast("Cuti {$leave->leave_number} diajukan dan menunggu persetujuan Kepala Unit.", variant: 'success');
        }
    }

    public function openApproveLeave(int $leave): void
    {
        $this->openLeaveDecision($leave, 'approve-leave');
    }

    public function openRejectLeave(int $leave): void
    {
        $this->openLeaveDecision($leave, 'reject-leave');
    }

    public function approveLeave(DecideLeaveRequest $decide): void
    {
        $leave = SimLeaveRequest::query()->findOrFail((int) $this->decideLeaveId);
        $result = $this->attempt(fn () => $decide->approve($leave, $this->leaveDecisionNote));

        if ($result instanceof SimLeaveRequest) {
            $count = $result->shifts()->where('status', ShiftStatus::NeedsReplacement->value)->count();
            Flux::modal('approve-leave')->close();
            Flux::toast("Cuti {$result->leave_number} disetujui.".($count > 0 ? " {$count} shift kini perlu pengganti di menu Jadwal & Shift." : ''), variant: 'success');
        }
    }

    public function rejectLeave(DecideLeaveRequest $decide): void
    {
        $leave = SimLeaveRequest::query()->findOrFail((int) $this->decideLeaveId);
        $result = $this->attempt(fn () => $decide->reject($leave, $this->leaveDecisionNote));

        if ($result instanceof SimLeaveRequest) {
            Flux::modal('reject-leave')->close();
            Flux::toast("Cuti {$result->leave_number} ditolak.", variant: 'success');
        }
    }

    /**
     * Data formulir dan keputusan cuti untuk view.
     *
     * @return array<string, mixed>
     */
    protected function leaveFormData(HrSettings $settings): array
    {
        $balance = app(LeaveBalance::class);
        $employee = ctype_digit($this->leaveEmployee) ? SimEmployee::query()->find((int) $this->leaveEmployee) : null;
        $year = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->leaveStart) === 1 ? (int) substr($this->leaveStart, 0, 4) : (int) now()->year;
        $deciding = $this->decideLeaveId !== null ? SimLeaveRequest::query()->with('employee')->find($this->decideLeaveId) : null;

        return [
            'canRequestLeave' => HrAccess::allows(SimAbility::RequestLeave),
            'canDecideLeave' => HrAccess::allows(SimAbility::ApproveLeave),
            'leaveEmployees' => HrAccess::allows(SimAbility::RequestLeave) ? SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get() : collect(),
            'leaveTypes' => LeaveType::cases(),
            'leaveRemaining' => $employee !== null ? ['year' => $year, 'days' => $balance->remaining($employee, $year, $settings), 'quota' => $settings->annualLeaveDays] : null,
            'decidingLeave' => $deciding,
            'decidingLeaveShifts' => $deciding !== null ? $this->shiftsDuringLeave($deciding) : collect(),
            'decidingLeaveRemaining' => $deciding !== null && $deciding->leave_type->usesQuota()
                ? $balance->remaining($deciding->employee, (int) $deciding->start_date->year, $settings, $deciding->id)
                : null,
        ];
    }

    /**
     * Penugasan bertugas pegawai pada tanggal cuti (yang akan menjadi "perlu pengganti" bila disetujui).
     *
     * @return Collection<int, SimShift>
     */
    private function shiftsDuringLeave(SimLeaveRequest $leave): Collection
    {
        return SimShift::query()->with(['shiftType', 'serviceUnit'])
            ->where('sim_employee_id', $leave->sim_employee_id)
            ->where('status', ShiftStatus::Assigned->value)
            ->whereDate('shift_date', '>=', $leave->start_date->toDateString())
            ->whereDate('shift_date', '<=', $leave->end_date->toDateString())
            ->orderBy('shift_date')->get();
    }

    private function openLeaveDecision(int $leave, string $modal): void
    {
        if (! HrAccess::allows(SimAbility::ApproveLeave)) {
            return;
        }

        $this->resetValidation();
        $this->decideLeaveId = SimLeaveRequest::query()->findOrFail($leave)->id;
        $this->leaveDecisionNote = '';
        Flux::modal($modal)->show();
    }
}
