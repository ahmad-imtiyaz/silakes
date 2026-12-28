<?php

namespace App\Simulation\Hr;

use App\Enums\AttendanceStatus;
use App\Enums\HrRequestStatus;
use App\Enums\ShiftStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimShift;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Pencocokan kehadiran dengan jadwal dinas (rancangan 13, *Kehadiran*):
 * - hadir tepat waktu: masuk ≤ jam mulai + toleransi (paket: 15 menit); lebih dari itu = terlambat;
 * - pulang cepat: pulang lebih dari toleransi sebelum jam selesai;
 * - presensi tidak lengkap: ada jam masuk tetapi tanpa jam pulang setelah shift selesai (tafsiran);
 * - tidak hadir: tanpa presensi dan tanpa cuti, setelah shift lewat;
 * - cuti: ada cuti disetujui (penugasan "perlu pengganti" karena cuti, atau masih bertugas tetapi
 *   cutinya sudah disetujui = benturan B-2);
 * - belum berlangsung / sedang berlangsung: shift belum selesai;
 * - presensi tanpa penugasan: hadir di luar jadwal.
 */
class AttendanceBook
{
    /**
     * @return list<AttendanceResult>
     */
    public function rows(CarbonInterface $from, CarbonInterface $to, HrSettings $settings, ?int $unitId = null, ?int $employeeId = null, ?CarbonInterface $now = null): array
    {
        $now = CarbonImmutable::parse(($now ?? now())->toDateTimeString());
        [$fromDay, $toDay] = [$from->format('Y-m-d'), $to->format('Y-m-d')];

        $shifts = SimShift::query()
            ->with(['shiftType', 'serviceUnit', 'employee', 'leaveRequest', 'attendance'])
            ->whereDate('shift_date', '>=', $fromDay)->whereDate('shift_date', '<=', $toDay)
            ->whereIn('status', [ShiftStatus::Assigned->value, ShiftStatus::NeedsReplacement->value])
            ->when($unitId !== null, fn ($query) => $query->where('sim_service_unit_id', $unitId))
            ->when($employeeId !== null, fn ($query) => $query->where('sim_employee_id', $employeeId))
            ->orderBy('shift_date')->orderBy('sim_shift_type_id')->orderBy('id')
            ->get();

        $leaves = SimLeaveRequest::query()
            ->where('status', HrRequestStatus::Approved->value)
            ->whereDate('start_date', '<=', $toDay)->whereDate('end_date', '>=', $fromDay)
            ->get();

        $rows = [];
        foreach ($shifts as $shift) {
            $leave = $shift->leaveRequest ?? $leaves->first(fn (SimLeaveRequest $item) => $item->sim_employee_id === $shift->sim_employee_id && $item->covers($shift->shift_date));

            if ($shift->status === ShiftStatus::NeedsReplacement && $leave === null) {
                continue; // dikosongkan tanpa cuti: tidak ada kehadiran yang diharapkan
            }

            $rows[] = $this->match($shift, $shift->attendance, $leave, $settings, $now);
        }

        $unscheduled = SimEmployeeAttendance::query()
            ->with('employee.serviceUnit')
            ->whereNull('sim_shift_id')
            ->whereDate('work_date', '>=', $fromDay)->whereDate('work_date', '<=', $toDay)
            ->when($employeeId !== null, fn ($query) => $query->where('sim_employee_id', $employeeId))
            ->when($unitId !== null, fn ($query) => $query->whereHas('employee', fn ($employee) => $employee->where('sim_service_unit_id', $unitId)))
            ->orderBy('work_date')->orderBy('id')
            ->get();

        foreach ($unscheduled as $attendance) {
            $rows[] = new AttendanceResult($attendance->employee, null, $attendance, AttendanceStatus::Unscheduled);
        }

        return $rows;
    }

    /** Cocokkan satu penugasan dengan presensinya. */
    public function match(SimShift $shift, ?SimEmployeeAttendance $attendance, ?SimLeaveRequest $leave, HrSettings $settings, CarbonInterface $now): AttendanceResult
    {
        [$start, $end] = $shift->window();
        $employee = $shift->employee;

        if ($attendance === null || $attendance->clock_in === null) {
            if ($leave !== null) {
                return new AttendanceResult($employee, $shift, $attendance, AttendanceStatus::OnLeave, leave: $leave);
            }

            $status = match (true) {
                $now->lt($start) => AttendanceStatus::Upcoming,
                $now->lt($end) => AttendanceStatus::Ongoing,
                default => AttendanceStatus::Absent,
            };

            return new AttendanceResult($employee, $shift, $attendance, $status);
        }

        $tolerance = $settings->lateToleranceMinutes;
        $lateMinutes = max(0, (int) floor(($attendance->clock_in->getTimestamp() - $start->getTimestamp()) / 60));
        $late = $lateMinutes > $tolerance;

        $earlyMinutes = $attendance->clock_out !== null ? max(0, (int) floor(($end->getTimestamp() - $attendance->clock_out->getTimestamp()) / 60)) : 0;
        $early = $attendance->clock_out !== null && $earlyMinutes > $tolerance;
        $incomplete = $attendance->clock_out === null && $now->gte($end);

        $status = match (true) {
            $late => AttendanceStatus::Late,
            $early => AttendanceStatus::EarlyLeave,
            $incomplete => AttendanceStatus::Incomplete,
            default => AttendanceStatus::OnTime,
        };

        return new AttendanceResult($employee, $shift, $attendance, $status, $late, $early, $incomplete, $late ? $lateMinutes : 0, $early ? $earlyMinutes : 0, $leave);
    }

    /**
     * Rekap hadir, cuti, dan lembur per pegawai. Saringan unit memakai unit penempatan pegawai.
     * "Jadwal" hanya menghitung shift yang sudah selesai, sama dengan dasbor ketenagaan.
     *
     * @return Collection<int, AttendanceRecapRow> kunci = id pegawai, urut nomor pegawai
     */
    public function recap(CarbonInterface $from, CarbonInterface $to, HrSettings $settings, ?int $unitId = null, ?CarbonInterface $now = null): Collection
    {
        $from = CarbonImmutable::parse($from->format('Y-m-d'));
        $to = CarbonImmutable::parse($to->format('Y-m-d'));
        $now = CarbonImmutable::parse(($now ?? now())->toDateTimeString());

        $employees = SimEmployee::withTrashed()->with('serviceUnit')
            ->when($unitId !== null, fn ($query) => $query->where('sim_service_unit_id', $unitId))
            ->get()->keyBy('id');

        /** @var Collection<int, AttendanceRecapRow> $recap */
        $recap = new Collection;
        $row = function (int $employeeId) use (&$recap, $employees): ?AttendanceRecapRow {
            if (! $employees->has($employeeId)) {
                return null;
            }

            if (! $recap->has($employeeId)) {
                $recap->put($employeeId, new AttendanceRecapRow($employees->get($employeeId)));
            }

            return $recap->get($employeeId);
        };

        foreach ($this->rows($from, $to, $settings, now: $now) as $result) {
            $item = $row($result->employee->id);
            if ($item === null) {
                continue;
            }

            if ($result->status === AttendanceStatus::Unscheduled) {
                $item->unscheduled++;
                $item->present++;

                continue;
            }

            if ($result->status === AttendanceStatus::OnLeave || ($result->shift !== null && $result->shift->window()[1]->gt($now))) {
                continue; // cuti dihitung sebagai hari cuti di bawah; shift yang belum selesai belum dihitung
            }

            $item->scheduled++;
            $item->present += $result->status->isPresent() ? 1 : 0;
            $item->late += $result->late ? 1 : 0;
            $item->early += $result->early ? 1 : 0;
            $item->incomplete += $result->incomplete ? 1 : 0;
            $item->absent += $result->status === AttendanceStatus::Absent ? 1 : 0;
        }

        $leaves = SimLeaveRequest::query()
            ->where('status', HrRequestStatus::Approved->value)
            ->whereDate('start_date', '<=', $to->toDateString())->whereDate('end_date', '>=', $from->toDateString())
            ->get();

        foreach ($leaves as $leave) {
            $item = $row($leave->sim_employee_id);
            if ($item !== null) {
                $start = CarbonImmutable::parse($leave->start_date->format('Y-m-d'))->max($from);
                $end = CarbonImmutable::parse($leave->end_date->format('Y-m-d'))->min($to);
                $item->leaveDays += (int) $start->diffInDays($end) + 1;
            }
        }

        $overtime = SimOvertimeRequest::query()
            ->where('status', HrRequestStatus::Approved->value)
            ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $to->toDateString())
            ->get();

        foreach ($overtime as $request) {
            $item = $row($request->sim_employee_id);
            if ($item !== null) {
                $item->overtimeHours += (float) $request->hours;
                $item->overtimeAmount += (float) $request->amount;
            }
        }

        return $recap->sortBy(fn (AttendanceRecapRow $item) => $item->employee->employee_number);
    }
}
