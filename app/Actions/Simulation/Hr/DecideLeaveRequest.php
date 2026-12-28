<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimShift;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\LeaveBalance;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit menyetujui atau menolak cuti (✅ Keputusan 3, satu tingkat). Saat disetujui, semua
 * penugasan pegawai itu pada tanggal cuti otomatis berstatus "perlu pengganti" (bukti praktik:
 * "lihat shift yang harus diisi kembali"). Penolakan wajib beralasan; keputusan tidak diubah lagi.
 */
class DecideLeaveRequest
{
    public function __construct(private SimContext $sim, private LeaveBalance $balance) {}

    public function approve(SimLeaveRequest $leave, ?string $note = null): SimLeaveRequest
    {
        return $this->decide($leave, HrRequestStatus::Approved, HrRules::text($note));
    }

    public function reject(SimLeaveRequest $leave, ?string $reason): SimLeaveRequest
    {
        return $this->decide($leave, HrRequestStatus::Rejected, HrRules::reason($reason, 'penolakan'));
    }

    private function decide(SimLeaveRequest $leave, HrRequestStatus $status, ?string $note): SimLeaveRequest
    {
        $this->sim->authorize(SimAbility::ApproveLeave);
        $this->sim->assertInWorkspace($leave);

        return DB::transaction(function () use ($leave, $status, $note): SimLeaveRequest {
            $leave = SimLeaveRequest::query()->with('employee')->lockForUpdate()->findOrFail($leave->id);

            if ($leave->status !== HrRequestStatus::Submitted) {
                throw new BusinessRuleException("Cuti {$leave->leave_number} sudah {$leave->status->label()}; keputusan tidak diubah lagi.");
            }

            $approved = $status === HrRequestStatus::Approved;

            if ($approved && $leave->leave_type->usesQuota()) {
                $remaining = $this->balance->remaining($leave->employee, $leave->start_date->year, HrSettings::for($this->sim->workspace()), $leave->id);
                SubmitLeaveRequest::assertQuota($remaining, $leave->days, $leave->employee, $leave->start_date->year);
            }

            $leave->update([
                'status' => $status,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $vacated = [];
            if ($approved) {
                $shifts = SimShift::query()
                    ->where('sim_employee_id', $leave->sim_employee_id)
                    ->where('status', ShiftStatus::Assigned->value)
                    ->whereDate('shift_date', '>=', $leave->start_date->toDateString())->whereDate('shift_date', '<=', $leave->end_date->toDateString())
                    ->lockForUpdate()
                    ->get();

                foreach ($shifts as $shift) {
                    $shift->update(['status' => ShiftStatus::NeedsReplacement, 'sim_leave_request_id' => $leave->id]);
                    $vacated[] = $shift->id;
                }
            }

            $this->sim->activity->log($approved ? 'leave_approved' : 'leave_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." {$leave->leave_type->label()} {$leave->leave_number} {$leave->employee->employee_number} {$leave->employee->name}"
                .($approved && $vacated !== [] ? '; '.count($vacated).' penugasan perlu pengganti' : ''),
                $leave, ['days' => $leave->days, 'shifts_needing_replacement' => $vacated], $note);

            return $leave;
        });
    }
}
