<?php

namespace App\Simulation\Hr;

use App\Enums\AttendanceStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimShift;

/**
 * Hasil pencocokan satu penugasan dengan presensinya (atau presensi tanpa penugasan = hadir di luar
 * jadwal). Satu presensi bisa sekaligus terlambat dan pulang cepat; `status` adalah keadaan utamanya.
 */
final readonly class AttendanceResult
{
    public function __construct(
        public SimEmployee $employee,
        public ?SimShift $shift,
        public ?SimEmployeeAttendance $attendance,
        public AttendanceStatus $status,
        public bool $late = false,
        public bool $early = false,
        public bool $incomplete = false,
        public int $lateMinutes = 0,
        public int $earlyMinutes = 0,
        public ?SimLeaveRequest $leave = null,
    ) {}

    /** Perlu dikoreksi Bagian SDM: presensi pulang tidak ada atau tidak hadir tanpa keterangan. */
    public function needsCorrection(): bool
    {
        return $this->status === AttendanceStatus::Incomplete || $this->status === AttendanceStatus::Absent;
    }
}
