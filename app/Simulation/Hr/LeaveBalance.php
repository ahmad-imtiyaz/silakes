<?php

namespace App\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Enums\LeaveType;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimLeaveRequest;

/**
 * Jatah dan sisa cuti tahunan (angka latihan di paket): sisa = jatah − hari cuti tahunan yang sudah
 * disetujui pada tahun itu (tahun tanggal mulai cuti).
 */
class LeaveBalance
{
    public function used(SimEmployee $employee, int $year, ?int $ignoreLeaveId = null): int
    {
        return (int) SimLeaveRequest::query()
            ->where('sim_employee_id', $employee->id)
            ->where('leave_type', LeaveType::Annual->value)
            ->where('status', HrRequestStatus::Approved->value)
            ->whereDate('start_date', '>=', "{$year}-01-01")->whereDate('start_date', '<=', "{$year}-12-31")
            ->when($ignoreLeaveId !== null, fn ($query) => $query->whereKeyNot($ignoreLeaveId))
            ->sum('days');
    }

    public function remaining(SimEmployee $employee, int $year, HrSettings $settings, ?int $ignoreLeaveId = null): int
    {
        return max(0, $settings->annualLeaveDays - $this->used($employee, $year, $ignoreLeaveId));
    }
}
