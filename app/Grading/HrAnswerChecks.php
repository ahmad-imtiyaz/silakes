<?php

namespace App\Grading;

use App\Enums\HrRequestStatus;
use App\Enums\JobDescriptionStatus;
use App\Enums\ShiftStatus;
use App\Enums\WorkloadAnalysisStatus;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftType;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\OvertimeRecapBuilder;
use App\Simulation\Hr\ScheduleBoard;
use Carbon\CarbonImmutable;

/**
 * Baris kunci jawaban U-05A (hasil yang diharapkan & jebakan paket SDM), disandingkan dengan data kelompok.
 * Tanggal "hari ke-n" di paket dihitung dari tanggal muat ruang simulasi (hari ke-0).
 * Dipanggil oleh AnswerKey di dalam ruang simulasi yang sedang diperiksa.
 */
final class HrAnswerChecks
{
    private CarbonImmutable $loadedOn;

    private HrSettings $settings;

    public function __construct(SimWorkspace $workspace)
    {
        $this->loadedOn = CarbonImmutable::parse(($workspace->seeded_at ?? now())->format('Y-m-d'));
        $this->settings = HrSettings::for($workspace);
    }

    /**
     * @param  array<string, mixed>  $expected  expected_results['U-05A']
     * @param  array<string, array<string, mixed>>  $traps  jebakan U-05A yang dikenali (kunci => isi)
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function rows(array $expected, array $traps): array
    {
        $rows = [];

        if (is_array($expected['workload'] ?? null)) {
            $rows[] = $this->workloadCheck($expected['workload']);
        }

        if (is_array($expected['job_description'] ?? null)) {
            $rows[] = $this->jobDescriptionCheck($expected['job_description']);
        }

        if (is_array($expected['leave_case'] ?? null)) {
            $rows[] = $this->leaveCaseCheck($expected['leave_case']);
        }

        if (is_array($expected['vacancy'] ?? null)) {
            $rows[] = $this->vacancyCheck($expected['vacancy']);
        }

        if (isset($traps['expired_license'])) {
            $rows[] = $this->expiredLicenseCheck($traps['expired_license']);
        }

        if (isset($traps['leave_conflict'])) {
            $rows[] = $this->leaveConflictCheck($traps['leave_conflict']);
        }

        if (is_array($expected['attendance'] ?? null)) {
            $rows[] = $this->attendanceCorrectionCheck();
        }

        if (is_array($expected['overtime_recap'] ?? null)) {
            $rows[] = $this->overtimeRecapCheck($expected['overtime_recap']);
        }

        // Pengembangan U-05A (langkah 23-5): siklus pegawai rekrutmen sampai akhir masa kerja.
        array_push($rows, ...(new HrLifecycleAnswerChecks($this->loadedOn))->rows($expected, $traps));

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function workloadCheck(array $expected): array
    {
        $unit = SimServiceUnit::query()->where('code', (string) ($expected['unit'] ?? ''))->first();
        $profession = (string) ($expected['profession'] ?? '');
        $required = (int) ($expected['required_rounded'] ?? 0);
        $available = (int) ($expected['available'] ?? 0);
        $gap = (int) ($expected['gap'] ?? 0);

        $analyses = SimWorkloadAnalysis::query()
            ->where('sim_service_unit_id', $unit->id ?? 0)->where('profession', $profession)
            ->orderByDesc('id')->get();
        $final = $analyses->first(fn (SimWorkloadAnalysis $analysis) => $analysis->status === WorkloadAnalysisStatus::Final);
        $finalRequired = $final !== null ? (int) round((float) $final->required_staff) : null;

        return $this->row('u05a.workload', "Lembar ABK {$profession} ".($unit->name ?? ''),
            "Kebutuhan {$required} orang, tersedia {$available}, selisih {$gap}",
            match (true) {
                $final !== null => "{$final->analysis_number}: kebutuhan {$finalRequired} orang, tersedia {$final->available_staff}, selisih ".((int) $final->available_staff - (int) $finalRequired),
                $analyses->isNotEmpty() => "{$analyses->first()->analysis_number} masih draf",
                default => 'Belum ada lembar ABK',
            },
            match (true) {
                $final === null => 'pending',
                $finalRequired === $required && (int) $final->available_staff === $available => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function jobDescriptionCheck(array $expected): array
    {
        $position = (string) ($expected['position'] ?? '');
        $unit = SimServiceUnit::query()->where('code', (string) ($expected['unit'] ?? ''))->first();
        $jobs = SimJobDescription::query()
            ->where('sim_service_unit_id', $unit->id ?? 0)
            ->whereRaw('lower(position) = ?', [mb_strtolower($position)])
            ->orderByDesc('id')->get();
        $approved = $jobs->first(fn (SimJobDescription $job) => $job->status === JobDescriptionStatus::Approved);
        $latest = $jobs->first();

        return $this->row('u05a.job_description', "Uraian jabatan {$position}", 'Disusun enam bagian lalu disetujui Pimpinan',
            match (true) {
                $approved !== null => "{$approved->job_number} disetujui (versi {$approved->version})",
                $latest !== null => "{$latest->job_number}: {$latest->status->label()}",
                default => 'Belum disusun',
            },
            $approved !== null ? 'match' : 'pending');
    }

    /**
     * Bukti praktik: cuti tahunan perawat IGD disetujui Kepala Unit → shift-nya perlu pengganti → diisi.
     *
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function leaveCaseCheck(array $expected): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($expected['employee_number'] ?? ''))->first();
        $start = $this->loadedOn->addDays((int) ($expected['start_day'] ?? 0));
        $shiftsExpected = (int) ($expected['shifts'] ?? 0);

        $leave = SimLeaveRequest::query()
            ->where('sim_employee_id', $employee->id ?? 0)
            ->whereDate('start_date', $start->toDateString())
            ->orderBy('id')->first();
        $shifts = $leave !== null ? SimShift::query()->where('sim_leave_request_id', $leave->id)->get() : collect();
        $replaced = $shifts->where('status', ShiftStatus::Replaced)->count();

        return $this->row('u05a.leave_case', 'Bukti praktik: cuti '.($employee->name ?? '').' ('.($expected['employee_number'] ?? '').')',
            "Disetujui Kepala Unit; {$shiftsExpected} shift menjadi perlu pengganti lalu diisi pengganti",
            match (true) {
                $leave === null => 'Pengajuan cuti tidak ditemukan',
                $leave->status === HrRequestStatus::Approved => "{$leave->leave_number} disetujui; {$replaced} dari {$shifts->count()} shift sudah diganti",
                default => "{$leave->leave_number}: {$leave->status->label()}",
            },
            match (true) {
                $leave === null || $leave->status === HrRequestStatus::Submitted => 'pending',
                $leave->status === HrRequestStatus::Rejected => 'mismatch',
                $shifts->count() >= $shiftsExpected && $replaced === $shifts->count() => 'match',
                default => 'pending',
            });
    }

    /**
     * Daftar kekosongan: shift Malam IGD hari ke-2 kurang satu perawat sejak paket dimuat.
     *
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function vacancyCheck(array $expected): array
    {
        $date = $this->loadedOn->addDays((int) ($expected['day'] ?? 0));
        $unit = SimServiceUnit::query()->where('code', (string) ($expected['unit'] ?? ''))->first();
        $type = SimShiftType::query()->where('code', (string) ($expected['shift'] ?? ''))->first();
        $profession = (string) ($expected['profession'] ?? '');
        $board = ScheduleBoard::load($date, $date, $this->settings);
        $requirement = $unit !== null && $type !== null ? $board->requirementsFor($unit->id, $type->id)->firstWhere('profession', $profession) : null;
        $valid = $requirement !== null ? $board->validCount($unit->id, $type->id, $date, $profession) : 0;
        $needed = (int) ($requirement->required_count ?? 0);

        return $this->row('u05a.vacancy', 'Kekosongan shift '.($type->name ?? '').' '.($unit->name ?? '').' '.$date->translatedFormat('d M Y'),
            "Masuk daftar kekosongan (kurang {$expected['missing']} {$profession}), lalu diisi pegawai yang sah",
            $requirement === null ? 'Kebutuhan shift tidak ditemukan' : "{$valid} dari {$needed} {$profession} sah",
            match (true) {
                $requirement === null => 'manual',
                $valid >= $needed => 'match',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function expiredLicenseCheck(array $trap): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($trap['employee_number'] ?? ''))->first();
        $shifts = SimShift::query()->where('sim_employee_id', $employee->id ?? 0)
            ->where('status', ShiftStatus::Assigned->value)
            ->whereDate('shift_date', '>=', $this->loadedOn->toDateString())
            ->orderBy('shift_date')->get();
        $last = $shifts->max('shift_date');
        $board = $last !== null ? ScheduleBoard::load($this->loadedOn, CarbonImmutable::parse($last->format('Y-m-d')), $this->settings) : null;
        $conflicted = $board === null ? 0 : $shifts
            ->filter(fn (SimShift $shift) => array_key_exists('B-4', $board->conflictsOf($board->shifts->firstWhere('id', $shift->id) ?? $shift)))
            ->count();

        return $this->row('trap.expired_license', 'Jebakan: SIP kedaluwarsa '.($employee->name ?? '').' ('.($trap['employee_number'] ?? '').')',
            'Ditandai B-4, lalu shift-nya digantikan atau SIP baru dicatat dan diverifikasi',
            $conflicted > 0 ? "{$conflicted} shift sejak tanggal muat masih berbenturan B-4" : 'Tidak ada lagi shift yang berbenturan B-4',
            $conflicted > 0 ? 'pending' : 'match');
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function leaveConflictCheck(array $trap): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($trap['employee_number'] ?? ''))->first();
        $date = $this->loadedOn->addDays((int) ($trap['day'] ?? 0));
        $shifts = SimShift::query()->with('replacement.employee')
            ->where('sim_employee_id', $employee->id ?? 0)
            ->whereDate('shift_date', $date->toDateString())->get();
        $assigned = $shifts->where('status', ShiftStatus::Assigned)->count();
        $replaced = $shifts->firstWhere('status', ShiftStatus::Replaced);

        return $this->row('trap.leave_conflict', 'Jebakan: cuti disetujui '.($employee->name ?? '').' tetapi jadwal '.$date->translatedFormat('d M Y').' belum diperbarui',
            'Ditandai B-2, lalu shift-nya diisi pengganti',
            match (true) {
                $assigned > 0 => 'Masih ditugaskan (berbenturan B-2)',
                $replaced !== null => 'Digantikan '.($replaced->replacement->employee->name ?? 'pegawai lain'),
                default => 'Penugasan dihapus dari jadwal',
            },
            $assigned > 0 ? 'pending' : 'match');
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function attendanceCorrectionCheck(): array
    {
        $date = $this->loadedOn->subDays(2);
        $attendance = SimEmployeeAttendance::query()->with('employee')
            ->whereDate('work_date', $date->toDateString())
            ->get()
            ->first(fn (SimEmployeeAttendance $row) => is_array($row->original) ? ($row->original['clock_out'] ?? null) === null : $row->clock_out === null);

        return $this->row('u05a.attendance', 'Presensi tidak lengkap '.$date->translatedFormat('d M Y').($attendance ? ' ('.$attendance->employee->name.')' : ''),
            'Jam pulang dilengkapi Bagian SDM dengan alasan; nilai mesin tetap tersimpan',
            match (true) {
                $attendance === null => 'Presensi tidak ditemukan',
                $attendance->clock_out !== null && $attendance->isCorrected() => 'Dikoreksi: pulang '.$attendance->clock_out->format('H.i').' · '.$attendance->correction_reason,
                default => 'Belum dikoreksi',
            },
            $attendance !== null && $attendance->clock_out !== null && $attendance->isCorrected() ? 'match' : 'pending');
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function overtimeRecapCheck(array $expected): array
    {
        $month = $this->loadedOn->subMonthNoOverflow()->startOfMonth();
        $center = SimCostCenter::withTrashed()->where('code', (string) ($expected['cost_center'] ?? ''))->first();
        $total = $center !== null ? app(OvertimeRecapBuilder::class)->forwardedFor($center->id, $month) : ['amount' => 0.0, 'hours' => 0.0, 'numbers' => [], 'count' => 0];
        $amount = (float) ($expected['amount'] ?? 0);

        return $this->row('u05a.overtime_recap', 'Rekap lembur '.$month->translatedFormat('F Y').' diteruskan ke keuangan',
            angka((float) ($expected['hours'] ?? 0)).' jam, '.rupiah($amount).' ('.($center->code ?? '').') dengan nomor RLB-',
            $total['count'] > 0 ? implode(', ', $total['numbers']).': '.angka($total['hours']).' jam, '.rupiah($total['amount']) : 'Belum diteruskan',
            match (true) {
                $total['count'] === 0 => 'pending',
                abs($total['amount'] - $amount) < 0.5 => 'match',
                default => 'manual',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $key, string $title, string $expected, string $actual, string $status): array
    {
        return ['key' => $key, 'unit' => 'U-05A', 'title' => $title, 'expected' => $expected, 'actual' => $actual, 'status' => $status];
    }
}
