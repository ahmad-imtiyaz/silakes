<?php

namespace App\Simulation\Hr;

use App\Models\Simulation\SimEmployee;

/**
 * Rekap hadir, cuti, dan lembur satu pegawai pada satu periode.
 */
final class AttendanceRecapRow
{
    public int $scheduled = 0;

    public int $present = 0;

    public int $late = 0;

    public int $early = 0;

    public int $incomplete = 0;

    public int $absent = 0;

    public int $unscheduled = 0;

    public int $leaveDays = 0;

    public float $overtimeHours = 0.0;

    public float $overtimeAmount = 0.0;

    public function __construct(public readonly SimEmployee $employee) {}
}
