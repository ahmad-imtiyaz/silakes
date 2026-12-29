<?php

namespace App\Simulation\Hr;

use App\Enums\AttendanceSource;
use App\Enums\HrRequestStatus;
use App\Enums\JobDescriptionStatus;
use App\Enums\ShiftStatus;
use App\Enums\VerificationStatus;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftRequirement;
use App\Models\Simulation\SimShiftType;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;

/**
 * Menyalin data SDM U-05A dari paket data ke workspace (dipanggil SimWorkspaceSeeder SETELAH data
 * keuangan, karena pegawai ditautkan ke pusat biaya): pusat biaya pegawai, register dokumen pegawai,
 * uraian jabatan contoh yang sudah disetujui, jenis & kebutuhan shift, jadwal dinas, cuti, presensi
 * tiruan, dan lembur. Tanggal di paket ditulis relatif terhadap saat data dimuat (mis. SIP yang
 * kedaluwarsa 10 hari lalu, jadwal 2 minggu sebelum sampai 2 minggu sesudah), jadi jebakannya selalu terlihat.
 *
 * Presensi "mesin" dibuat untuk penugasan yang sudah dimulai (jam pulang hanya bila shift sudah selesai);
 * cuti yang disetujui dari paket TIDAK mengosongkan jadwal (jebakan leave_conflict: jadwal dibuat sebelum
 * cuti disetujui).
 */
class HrDataCopier
{
    public function __construct(private SimNumberGenerator $numbers, private HrDevelopmentCopier $development) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units  kode unit layanan => id
     */
    public function copy(SimWorkspace $workspace, array $payload, array $units): void
    {
        $this->linkCostCenters($payload);

        $employees = SimEmployee::query()->pluck('id', 'employee_number');
        $today = CarbonImmutable::now()->startOfDay();

        foreach ($this->rows($payload, 'employee_documents') as $row) {
            if (! isset($employees[$row['employee']])) {
                continue;
            }

            $issued = $today->subDays((int) ($row['issued_days_ago'] ?? 0));
            $verified = (bool) ($row['verified'] ?? true);

            SimEmployeeDocument::query()->create([
                'sim_employee_id' => $employees[$row['employee']],
                'type' => $row['type'],
                'name' => $row['name'],
                'number' => $row['number'],
                'issued_on' => $issued->toDateString(),
                'expires_on' => isset($row['expires_in_days']) ? $today->addDays((int) $row['expires_in_days'])->toDateString() : null,
                'verification_status' => $verified ? VerificationStatus::Verified : VerificationStatus::Pending,
                'verified_at' => $verified ? CarbonImmutable::now()->subDays(min(7, (int) ($row['issued_days_ago'] ?? 0)))->subHour() : null,
                'verification_note' => $verified ? 'Diverifikasi dari paket data (simulasi).' : null,
                'notes' => $row['notes'] ?? null,
            ]);
        }

        foreach ($this->rows($payload, 'job_descriptions') as $row) {
            $effective = ($row['effective'] ?? 'year_start') === 'year_start' ? $today->startOfYear() : CarbonImmutable::parse((string) $row['effective']);
            $decidedAt = $effective->setTime(9, 0)->min(CarbonImmutable::now()->subMinute());

            SimJobDescription::query()->create([
                'job_number' => $this->numbers->hrNumber($workspace, 'UJ'),
                'position' => $row['position'],
                'sim_service_unit_id' => isset($row['unit']) ? ($units[$row['unit']] ?? null) : null,
                'version' => (int) ($row['version'] ?? 1),
                'purpose' => $row['purpose'],
                'duties' => $row['duties'],
                'responsibilities' => $row['responsibilities'],
                'outputs' => $row['outputs'],
                'competencies' => $row['competencies'],
                'qualifications' => $row['qualifications'],
                'effective_from' => $effective->toDateString(),
                'status' => JobDescriptionStatus::Approved,
                'submitted_at' => $decidedAt,
                'decided_at' => $decidedAt,
                'decision_note' => 'Uraian jabatan awal dari paket data (simulasi).',
            ]);
        }

        $this->copySchedule($workspace, $payload, $units, $employees->all(), $today);

        // Pengembangan U-05A (rancangan 19): orientasi pegawai baru dan riwayat pelatihan.
        $this->development->copy($workspace, $payload, $employees->all(), $today);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units
     * @param  array<string, int>  $employees  nomor pegawai => id
     */
    private function copySchedule(SimWorkspace $workspace, array $payload, array $units, array $employees, CarbonImmutable $today): void
    {
        $types = [];
        foreach ($this->rows($payload, 'shift_types') as $position => $row) {
            $types[$row['code']] = SimShiftType::query()->create([
                'code' => $row['code'],
                'name' => $row['name'],
                'starts_at' => $row['starts_at'].':00',
                'ends_at' => $row['ends_at'].':00',
                'position' => $position + 1,
            ]);
        }

        if ($types === []) {
            return; // paket tanpa jadwal dinas
        }

        foreach ($this->rows($payload, 'shift_requirements') as $row) {
            if (isset($units[$row['unit']], $types[$row['shift']])) {
                SimShiftRequirement::query()->create([
                    'sim_service_unit_id' => $units[$row['unit']],
                    'sim_shift_type_id' => $types[$row['shift']]->id,
                    'profession' => $row['profession'],
                    'required_count' => (int) $row['count'],
                    'competency' => $row['competency'] ?? null,
                ]);
            }
        }

        $exceptions = [];
        foreach ($this->rows($payload, 'attendance_exceptions') as $row) {
            $exceptions[$row['employee'].'|'.(int) $row['day']] = $row;
        }

        $now = CarbonImmutable::now();
        $attendances = [];

        foreach ($this->rows($payload, 'shift_roster') as $index => $row) {
            if (! isset($units[$row['unit']], $types[$row['shift']], $employees[$row['employee']])) {
                continue;
            }

            $date = $today->addDays((int) $row['day']);
            $type = $types[$row['shift']];
            $shift = SimShift::query()->create([
                'sim_service_unit_id' => $units[$row['unit']],
                'sim_employee_id' => $employees[$row['employee']],
                'sim_shift_type_id' => $type->id,
                'shift_date' => $date->toDateString(),
                'status' => ShiftStatus::Assigned,
            ]);

            [$start, $end] = $type->window($date);
            $exception = $exceptions[$row['employee'].'|'.(int) $row['day']] ?? null;
            $kind = $exception['kind'] ?? null;

            if ($start->gt($now) || $kind === 'absent') {
                continue;
            }

            $clockIn = $kind === 'late' ? $start->addMinutes((int) $exception['minutes']) : $start->subMinutes(4 + ($index * 7) % 11);
            $clockOut = $kind === 'early' ? $end->subMinutes((int) $exception['minutes']) : $end->addMinutes(($index * 5) % 9);

            if ($clockIn->gt($now)) {
                continue;
            }

            $attendances[] = [
                'sim_workspace_id' => $workspace->id,
                'sim_employee_id' => $employees[$row['employee']],
                'sim_shift_id' => $shift->id,
                'work_date' => $date->toDateString(),
                'clock_in' => $clockIn->toDateTimeString(),
                'clock_out' => $kind === 'no_clock_out' || $clockOut->gt($now) ? null : $clockOut->toDateTimeString(),
                'source' => AttendanceSource::Machine->value,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        foreach (array_chunk($attendances, 200) as $chunk) {
            SimEmployeeAttendance::query()->insert($chunk);
        }

        foreach ($this->rows($payload, 'leave_requests') as $row) {
            if (! isset($employees[$row['employee']])) {
                continue;
            }

            $start = $today->addDays((int) $row['start_day']);
            $end = $today->addDays((int) $row['end_day']);
            $requestedAt = $start->subDays(10)->setTime(8, 0)->min($now->subDays(2));
            $approved = ($row['status'] ?? 'submitted') === HrRequestStatus::Approved->value;

            SimLeaveRequest::query()->create([
                'leave_number' => $this->numbers->hrNumber($workspace, 'CT'),
                'sim_employee_id' => $employees[$row['employee']],
                'leave_type' => $row['type'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => (int) $start->diffInDays($end) + 1,
                'reason' => $row['reason'],
                'status' => $row['status'] ?? HrRequestStatus::Submitted->value,
                'requested_at' => $requestedAt,
                'decided_at' => $approved ? $requestedAt->addDay() : null,
                'decision_note' => $approved ? 'Disetujui Kepala Unit (data paket, simulasi).' : null,
            ]);
        }

        $rates = SimEmployee::query()->pluck('overtime_rate', 'id');

        foreach ($this->rows($payload, 'overtime_requests') as $row) {
            if (! isset($employees[$row['employee']])) {
                continue;
            }

            $date = ($row['month'] ?? null) === 'previous'
                ? $today->subMonthNoOverflow()->startOfMonth()->addDays((int) $row['day'] - 1)
                : $today->addDays((int) ($row['day_offset'] ?? 0));
            if (($row['same_month'] ?? false) && $date->lt($today->startOfMonth())) {
                $date = $today->startOfMonth();
            }
            [$startHour, $startMinute] = array_map(intval(...), explode(':', $row['start']));
            [$endHour, $endMinute] = array_map(intval(...), explode(':', $row['end']));
            $minutes = ($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute);
            $hours = round(($minutes > 0 ? $minutes : $minutes + 1440) / 60, 2);
            $approved = ($row['status'] ?? 'submitted') === HrRequestStatus::Approved->value;
            $rate = (float) ($rates[$employees[$row['employee']]] ?? 0);
            $requestedAt = $date->setTime(20, 0)->min($now->subHour());

            SimOvertimeRequest::query()->create([
                'overtime_number' => $this->numbers->hrNumber($workspace, 'LB'),
                'sim_employee_id' => $employees[$row['employee']],
                'work_date' => $date->toDateString(),
                'start_time' => $row['start'].':00',
                'end_time' => $row['end'].':00',
                'hours' => $hours,
                'reason' => $row['reason'],
                'hourly_rate' => $approved ? $rate : null,
                'amount' => $approved ? round($hours * $rate, 2) : null,
                'status' => $row['status'] ?? HrRequestStatus::Submitted->value,
                'requested_at' => $requestedAt,
                'decided_at' => $approved ? $requestedAt->addDay()->setTime(10, 0)->min($now) : null,
                'decision_note' => $approved ? 'Disetujui Kepala Unit (data paket, simulasi).' : null,
            ]);
        }
    }

    /**
     * Pusat biaya pegawai: yang ditulis di paket (`cost_center`), atau pusat biaya milik unit pegawai.
     *
     * @param  array<string, mixed>  $payload
     */
    private function linkCostCenters(array $payload): void
    {
        $byCode = SimCostCenter::query()->pluck('id', 'code');
        $byUnit = SimCostCenter::query()->whereNotNull('sim_service_unit_id')->pluck('id', 'sim_service_unit_id');

        if ($byCode->isEmpty()) {
            return; // paket tanpa data keuangan lanjutan
        }

        $explicit = collect($this->rows($payload, 'employees'))->filter(fn (array $row) => isset($row['cost_center']))->pluck('cost_center', 'employee_number');

        foreach (SimEmployee::query()->get() as $employee) {
            $center = isset($explicit[$employee->employee_number]) ? ($byCode[$explicit[$employee->employee_number]] ?? null) : ($byUnit[$employee->sim_service_unit_id] ?? null);

            if ($center !== null) {
                $employee->update(['sim_cost_center_id' => $center]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        return array_values((array) ($payload[$key] ?? []));
    }
}
