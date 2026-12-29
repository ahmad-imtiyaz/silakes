<?php

use App\Actions\Simulation\Finance\SaveCostSheet;
use App\Actions\Simulation\Hr\CorrectAttendance;
use App\Actions\Simulation\Hr\DecideLeaveRequest;
use App\Actions\Simulation\Hr\DecideOvertimeRequest;
use App\Actions\Simulation\Hr\FinalizeWorkloadAnalysis;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Actions\Simulation\Hr\RecordEmployeeDocument;
use App\Actions\Simulation\Hr\ReplaceShift;
use App\Actions\Simulation\Hr\SaveShift;
use App\Actions\Simulation\Hr\SaveWorkloadAnalysis;
use App\Actions\Simulation\Hr\SubmitLeaveRequest;
use App\Actions\Simulation\Hr\SubmitOvertimeRequest;
use App\Actions\Simulation\Hr\VerifyEmployeeDocument;
use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\CostLineSource;
use App\Enums\HrRequestStatus;
use App\Enums\ShiftStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftRequirement;
use App\Models\Simulation\SimShiftType;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Datasets\RsuHrData;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Hr\AttendanceBook;
use App\Simulation\Hr\AttendanceResult;
use App\Simulation\Hr\HrDashboard;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\ScheduleBoard;
use App\Simulation\Hr\ScheduleVacancy;
use App\Simulation\Hr\WorkloadCase;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05A SDM, backend lanjutan (langkah 17-4): jadwal dinas & benturan B-1–B-4, daftar kekosongan,
 * pengganti, cuti (CT-) & lembur (LB-) dengan persetujuan Kepala Unit, kehadiran & koreksi,
 * rekap lembur (RLB-) → lembar biaya U-05B, dasbor ketenagaan. Rancangan: docs/erd/13-u05a-sdm.md.
 * Tanggal muat dikunci Senin 15 Feb 2027 09.00, jadi hari ke-0 = 15 Feb 2027.
 */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-15 09:00'));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function hsDay(int $offset): CarbonImmutable
{
    return CarbonImmutable::parse('2027-02-15')->addDays($offset);
}

function hsEmployee(string $number): SimEmployee
{
    return SimEmployee::query()->where('employee_number', $number)->firstOrFail();
}

function hsShift(string $number, int $day): SimShift
{
    return SimShift::query()->with(['shiftType', 'employee'])
        ->where('sim_employee_id', hsEmployee($number)->id)
        ->whereDate('shift_date', hsDay($day)->toDateString())
        ->where('status', '!=', ShiftStatus::Replaced->value)
        ->sole();
}

function hsType(string $code): SimShiftType
{
    return SimShiftType::query()->where('code', $code)->firstOrFail();
}

function hsBoard(int $from, int $to): ScheduleBoard
{
    return ScheduleBoard::load(hsDay($from), hsDay($to), HrSettings::for(app(CurrentWorkspace::class)->get()));
}

/**
 * @param  array<string, mixed>  $data
 */
function hsAssign(SimWorkspace $ws, array $data, SimRole $role = SimRole::UnitHead): SimShift
{
    return asSimRole($ws, $role, function () use ($data) {
        $payload = [
            'employee' => hsEmployee($data['employee'])->id,
            'unit' => simUnit($data['unit'])->id,
            'shift_type' => hsType($data['shift'])->id,
            'date' => hsDay($data['day'])->toDateString(),
        ];

        return app(SaveShift::class)->assign($payload);
    });
}

describe('paket data: jadwal dinas, cuti, presensi, lembur', function () {
    it('memuat jenis shift, kebutuhan shift, dan jadwal 4 minggu dengan satu shift Malam IGD kurang perawat', function () {
        inWorkspace($this->ws, function () {
            expect(SimShiftType::query()->orderBy('position')->get()->map(fn ($t) => $t->code.' '.$t->timeRange())->all())
                ->toBe(['P 07.00–14.00', 'S 14.00–21.00', 'M 21.00–07.00'])
                ->and(hsType('M')->crossesMidnight())->toBeTrue()
                ->and(SimShiftRequirement::query()->count())->toBe(8)
                ->and(SimShift::query()->count())->toBe(count(RsuHrData::roster()))
                ->and(count(RsuHrData::roster()))->toBe(28 * 11 - 1)
                ->and(SimShift::query()->min('shift_date'))->toStartWith('2027-02-01')
                ->and(SimShift::query()->max('shift_date'))->toStartWith('2027-02-28')
                // PGW-021 (SIP belum diverifikasi) dan PGW-022 (tidak aktif) tidak dijadwalkan.
                ->and(SimShift::query()->whereIn('sim_employee_id', [hsEmployee('PGW-021')->id, hsEmployee('PGW-022')->id])->exists())->toBeFalse();

            $vacancies = collect(hsBoard(2, 2)->vacancies(simUnit('IGD')->id));
            $night = $vacancies->first(fn (ScheduleVacancy $v) => $v->requirement->shiftType->code === 'M' && $v->requirement->profession === 'Perawat');

            expect($night)->not->toBeNull()
                ->and($night->filled)->toBe(1)
                ->and($night->missing())->toBe(1)
                ->and($night->needsReplacement)->toHaveCount(0);
        });
    });

    it('menyiapkan cuti, lembur, dan presensi tiruan relatif terhadap tanggal muat', function () {
        inWorkspace($this->ws, function () {
            $leaves = SimLeaveRequest::query()->orderBy('leave_number')->get();

            expect($leaves->map(fn ($l) => [$l->leave_number, $l->employee->employee_number, $l->status->value, $l->start_date->toDateString(), $l->days])->all())->toBe([
                ['CT-0001', 'PGW-015', 'approved', '2027-01-01', 3],
                ['CT-0002', 'PGW-018', 'approved', '2027-02-21', 1],
                ['CT-0003', 'PGW-014', 'submitted', '2027-02-18', 2],
            ]);

            $overtime = SimOvertimeRequest::query()->orderBy('overtime_number')->get();
            expect($overtime->map(fn ($o) => [$o->overtime_number, $o->employee->employee_number, $o->work_date->toDateString(), (float) $o->hours, $o->status->value, (float) $o->amount])->all())->toBe([
                ['LB-0001', 'PGW-014', '2027-01-05', 3.0, 'approved', 105000.0],
                ['LB-0002', 'PGW-016', '2027-01-09', 2.0, 'approved', 70000.0],
                ['LB-0003', 'PGW-005', '2027-01-12', 2.5, 'approved', 250000.0],
                ['LB-0004', 'PGW-015', '2027-02-14', 2.0, 'submitted', 0.0],
                // Pengembangan U-05A (23-4): lembur Eko 3 hari lalu, tetap di bulan berjalan, belum direkap.
                ['LB-0005', 'PGW-020', '2027-02-12', 2.0, 'approved', 60000.0],
            ]);

            // 14 hari lampau × 11 penugasan − 1 tidak hadir + 4 shift Pagi hari ini yang sudah dimulai (tanpa jam pulang).
            expect(SimEmployeeAttendance::query()->count())->toBe(14 * 11 - 1 + 4)
                ->and(SimEmployeeAttendance::query()->whereDate('work_date', '2027-02-15')->whereNull('clock_out')->count())->toBe(4)
                ->and(SimEmployeeAttendance::query()->where('source', '!=', AttendanceSource::Machine->value)->exists())->toBeFalse();
        });
    });

    it('mencatat jebakan leave_conflict dan hasil yang diharapkan U-05A', function () {
        $traps = collect(RsuSehatBersamaDataset::traps())->where('unit', 'U-05A')->pluck('key')->all();
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05A'];

        expect($traps)->toBe(['expired_license', 'leave_conflict', 'ineligible_applicant'])
            ->and($expected['leave_case'])->toMatchArray(['employee_number' => 'PGW-014', 'days' => 2, 'shifts' => 2])
            ->and($expected['overtime_recap'])->toMatchArray(['cost_center' => 'PB-04', 'hours' => 7.5, 'amount' => 425000])
            ->and($expected['vacancy'])->toMatchArray(['day' => 2, 'shift' => 'M', 'missing' => 1]);
    });
});

describe('benturan jadwal B-1 sampai B-4', function () {
    it('menandai SIP kedaluwarsa (B-4) dan cuti disetujui yang jadwalnya belum diperbarui (B-2)', function () {
        inWorkspace($this->ws, function () {
            $board = hsBoard(0, 6);

            expect(array_keys($board->conflictsOf(hsShift('PGW-017', 1))))->toBe(['B-4'])
                ->and($board->conflictsOf(hsShift('PGW-017', 1))['B-4'])->toContain('SIP tidak berlaku')
                ->and(array_keys($board->conflictsOf(hsShift('PGW-018', 6))))->toBe(['B-2'])
                ->and($board->conflictsOf(hsShift('PGW-018', 6))['B-2'])->toContain('CT-0002')
                ->and($board->conflictsOf(hsShift('PGW-013', 1)))->toBe([]);

            // Shift PGW-017 dan PGW-018 tidak sah, jadi masuk daftar kekosongan.
            $slots = collect($board->vacancies(simUnit('IGD')->id))->map(fn (ScheduleVacancy $v) => $v->date->format('d').$v->requirement->shiftType->code);
            expect($slots)->toContain('16M', '17M', '21M');
        });
    });

    it('menolak penugasan baru yang berbenturan dan menerima yang sah', function () {
        $reject = fn (array $data, string $code) => expect(fn () => hsAssign($this->ws, $data))->toThrow(BusinessRuleException::class, $code);

        $reject(['employee' => 'PGW-017', 'unit' => 'IGD', 'shift' => 'P', 'day' => 1], 'B-4: ');
        $reject(['employee' => 'PGW-028', 'unit' => 'IGD', 'shift' => 'M', 'day' => 2], 'sertifikat BTCLS');
        $reject(['employee' => 'PGW-022', 'unit' => 'RM', 'shift' => 'P', 'day' => 2], 'B-3: ');
        $reject(['employee' => 'PGW-005', 'unit' => 'IGD', 'shift' => 'M', 'day' => 2], 'B-1: ');
        $reject(['employee' => 'PGW-018', 'unit' => 'IGD', 'shift' => 'P', 'day' => 6], 'B-2: ');
        $reject(['employee' => 'PGW-009', 'unit' => 'IGD', 'shift' => 'M', 'day' => 2], 'tidak termasuk kebutuhan shift');
        $reject(['employee' => 'PGW-016', 'unit' => 'IGD', 'shift' => 'M', 'day' => -1], 'sudah lewat');

        expect(fn () => hsAssign($this->ws, ['employee' => 'PGW-016', 'unit' => 'IGD', 'shift' => 'M', 'day' => 2], SimRole::Employee))
            ->toThrow(AuthorizationException::class);

        // Mengisi kekosongan shift Malam hari ke-2.
        $shift = hsAssign($this->ws, ['employee' => 'PGW-016', 'unit' => 'IGD', 'shift' => 'M', 'day' => 2], SimRole::HrOfficer);

        inWorkspace($this->ws, function () use ($shift) {
            expect($shift->status)->toBe(ShiftStatus::Assigned)
                ->and($shift->creator_sim_role)->toBe('hr_officer')
                ->and(collect(hsBoard(2, 2)->vacancies(simUnit('IGD')->id))->filter(fn (ScheduleVacancy $v) => $v->requirement->shiftType->code === 'M'))->toHaveCount(0);
        });

        expect(Activity::query()->where('event', 'shift_assigned')->sole()->properties['sim_role'] ?? null)->toBe('hr_officer');
    });

    it('SIP baru yang diverifikasi menghapus benturan B-4 di semua jadwal pegawai itu', function () {
        asSimRole($this->ws, SimRole::HrOfficer, function () {
            $document = app(RecordEmployeeDocument::class)->handle(hsEmployee('PGW-017'), [
                'type' => 'sip', 'name' => 'SIP', 'number' => 'SIP-FIKTIF/RSSB/017-B',
                'issued_on' => '2027-02-15', 'expires_on' => '2032-02-14',
            ]);

            expect(hsBoard(1, 1)->conflictsOf(hsShift('PGW-017', 1)))->toHaveKey('B-4'); // belum diverifikasi

            app(VerifyEmployeeDocument::class)->verify($document);

            expect(hsBoard(1, 1)->conflictsOf(hsShift('PGW-017', 1)))->toBe([]);
        });
    });

    it('menghapus penugasan yang belum lewat; penugasan lampau dan yang sudah berpresensi tidak bisa dihapus', function () {
        asSimRole($this->ws, SimRole::UnitHead, function () {
            $shift = hsShift('PGW-013', 1);
            app(SaveShift::class)->remove($shift, 'Diganti jadwal pelatihan');

            expect(SimShift::query()->find($shift->id))->toBeNull()
                ->and(fn () => app(SaveShift::class)->remove(hsShift('PGW-013', -2)))->toThrow(BusinessRuleException::class, 'sudah lewat')
                ->and(fn () => app(SaveShift::class)->remove(hsShift('PGW-008', 0)))->toThrow(BusinessRuleException::class, 'presensi');
        });
    });
});

describe('bukti praktik: setujui cuti pegawai fiktif dan isi shift yang kosong', function () {
    it('cuti disetujui Kepala Unit membuat 2 shift perlu pengganti, lalu diisi pengganti yang sah', function () {
        $leave = inWorkspace($this->ws, fn () => SimLeaveRequest::query()->where('leave_number', 'CT-0003')->sole());

        expect(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecideLeaveRequest::class)->approve($leave)))->toThrow(AuthorizationException::class);

        asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecideLeaveRequest::class)->approve($leave, 'Silakan, jadwal diatur ulang.'));

        inWorkspace($this->ws, function () use ($leave) {
            $shifts = SimShift::query()->where('sim_leave_request_id', $leave->id)->orderBy('shift_date')->get();

            expect($leave->refresh()->status)->toBe(HrRequestStatus::Approved)
                ->and($leave->decider_sim_role)->toBe('unit_head')
                ->and($shifts->map(fn ($s) => [$s->shift_date->toDateString(), $s->status])->all())->toBe([
                    ['2027-02-18', ShiftStatus::NeedsReplacement],
                    ['2027-02-19', ShiftStatus::NeedsReplacement],
                ]);

            $board = hsBoard(3, 4);
            $vacancy = collect($board->vacancies(simUnit('IGD')->id))->first(fn (ScheduleVacancy $v) => $v->date->day === 18 && $v->requirement->shiftType->code === 'M');
            expect($vacancy->needsReplacement->pluck('id')->all())->toBe([$shifts[0]->id])
                ->and($board->candidates($shifts[0])->pluck('employee_number')->all())->toBe(['PGW-016', 'PGW-013', 'PGW-018', 'PGW-019'])
                ->and($board->candidates($shifts[1])->first()->employee_number)->toBe('PGW-015');
        });

        $shifts = inWorkspace($this->ws, fn () => SimShift::query()->where('sim_leave_request_id', $leave->id)->orderBy('shift_date')->get());

        expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(ReplaceShift::class)->handle($shifts[0], hsEmployee('PGW-017')->id)))
            ->toThrow(BusinessRuleException::class, 'Pengganti ditolak')
            ->and(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(ReplaceShift::class)->handle($shifts[0], hsEmployee('PGW-005')->id)))
            ->toThrow(BusinessRuleException::class, 'berprofesi sama');

        asSimRole($this->ws, SimRole::UnitHead, function () use ($shifts) {
            app(ReplaceShift::class)->handle($shifts[0], hsEmployee('PGW-016')->id, 'Tukar libur');
            app(ReplaceShift::class)->handle($shifts[1], hsEmployee('PGW-015')->id);
        });

        inWorkspace($this->ws, function () use ($shifts) {
            expect($shifts[0]->refresh()->status)->toBe(ShiftStatus::Replaced)
                ->and($shifts[0]->replacement->employee->employee_number)->toBe('PGW-016')
                ->and($shifts[0]->replacement->notes)->toBe('Tukar libur')
                ->and(collect(hsBoard(3, 4)->vacancies(simUnit('IGD')->id))->filter(fn (ScheduleVacancy $v) => $v->requirement->shiftType->code === 'M'))->toHaveCount(0);

            // Pengganti dihapus → penugasan yang digantikan kembali "perlu pengganti".
            asSimRole($this->ws, SimRole::UnitHead, fn () => app(SaveShift::class)->remove($shifts[0]->replacement));
            expect($shifts[0]->refresh()->status)->toBe(ShiftStatus::NeedsReplacement);
        });

        expect(Activity::query()->where('event', 'leave_approved')->sole()->properties['shifts_needing_replacement'] ?? [])->toHaveCount(2)
            ->and(Activity::query()->where('event', 'shift_replaced')->count())->toBe(2);
    });

    it('jebakan leave_conflict selesai dengan mengisi pengganti shift yang berbenturan B-2', function () {
        $shift = inWorkspace($this->ws, fn () => hsShift('PGW-018', 6));

        $new = asSimRole($this->ws, SimRole::UnitHead, fn () => app(ReplaceShift::class)->handle($shift, inWorkspace($this->ws, fn () => hsBoard(6, 6)->candidates($shift)->first()->id)));

        inWorkspace($this->ws, function () use ($shift, $new) {
            expect($shift->refresh()->status)->toBe(ShiftStatus::Replaced)
                ->and(hsBoard(6, 6)->isValid($new))->toBeTrue();
        });
    });

    it('Pegawai mengajukan cuti; jatah cuti tahunan, tanggal bertumpuk, dan alasan penolakan diperiksa', function () {
        $submit = fn (array $data) => asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitLeaveRequest::class)->handle($data + [
            'employee' => hsEmployee('PGW-015')->id, 'leave_type' => 'annual', 'reason' => 'Urusan keluarga (fiktif)',
        ]));

        // Sisa = 12 − 3 (CT-0001, Januari 2027).
        expect(fn () => $submit(['start_date' => '2027-03-01', 'end_date' => '2027-03-10']))->toThrow(BusinessRuleException::class, 'tinggal 9 hari')
            ->and(fn () => $submit(['start_date' => '2027-03-10', 'end_date' => '2027-03-01']))->toThrow(BusinessRuleException::class, 'tidak boleh sebelum')
            ->and(fn () => $submit(['start_date' => '2027-12-30', 'end_date' => '2028-01-02']))->toThrow(BusinessRuleException::class, 'lintas tahun')
            ->and(fn () => $submit(['start_date' => '2027-03-01', 'end_date' => '2027-03-02', 'reason' => '']))->toThrow(BusinessRuleException::class, 'alasan cuti')
            ->and(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(SubmitLeaveRequest::class)->handle(['employee' => 1])))->toThrow(AuthorizationException::class);

        $leave = $submit(['start_date' => '2027-03-01', 'end_date' => '2027-03-09']);
        expect($leave->leave_number)->toBe('CT-0004')
            ->and($leave->days)->toBe(9)
            ->and($leave->requester_sim_role)->toBe('employee')
            ->and(fn () => $submit(['leave_type' => 'sick', 'start_date' => '2027-03-05', 'end_date' => '2027-03-05']))->toThrow(BusinessRuleException::class, 'bertumpuk');

        expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecideLeaveRequest::class)->reject($leave, 'no')))->toThrow(BusinessRuleException::class, 'alasan penolakan');

        $rejected = asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecideLeaveRequest::class)->reject($leave, 'Bertepatan dengan akreditasi (fiktif).'));
        expect($rejected->status)->toBe(HrRequestStatus::Rejected)
            ->and(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecideLeaveRequest::class)->approve($rejected)))->toThrow(BusinessRuleException::class, 'tidak diubah');
    });
});

describe('kehadiran dicocokkan dengan jadwal', function () {
    it('menghitung tepat waktu, terlambat, pulang cepat, presensi tidak lengkap, tidak hadir, dan belum berlangsung', function () {
        inWorkspace($this->ws, function () {
            $settings = HrSettings::for($this->ws);
            $rows = collect(app(AttendanceBook::class)->rows(hsDay(-14), hsDay(0), $settings));
            $status = fn (string $number, int $day) => $rows->first(fn (AttendanceResult $r) => $r->employee->employee_number === $number && $r->shift?->shift_date->isSameDay(hsDay($day)));

            expect($status('PGW-019', -3)->status)->toBe(AttendanceStatus::Late)
                ->and($status('PGW-019', -3)->lateMinutes)->toBe(25)
                ->and($status('PGW-013', -5)->status)->toBe(AttendanceStatus::EarlyLeave)
                ->and($status('PGW-008', -2)->status)->toBe(AttendanceStatus::Incomplete)
                ->and($status('PGW-016', -7)->status)->toBe(AttendanceStatus::Absent)
                ->and($status('PGW-013', -4)->status)->toBe(AttendanceStatus::OnTime) // hari ke-−1 PGW-013 libur
                ->and($status('PGW-008', 0)->status)->toBe(AttendanceStatus::OnTime) // shift Pagi hari ini sedang berjalan
                ->and($rows->filter(fn (AttendanceResult $r) => $r->late)->count())->toBe(3)
                ->and($rows->filter(fn (AttendanceResult $r) => $r->early)->count())->toBe(1)
                ->and($rows->filter(fn (AttendanceResult $r) => $r->status === AttendanceStatus::Absent)->count())->toBe(1);

            $upcoming = collect(app(AttendanceBook::class)->rows(hsDay(0), hsDay(0), $settings))->first(fn (AttendanceResult $r) => $r->shift?->shiftType->code === 'S');
            expect($upcoming->status)->toBe(AttendanceStatus::Upcoming);

            $recap = app(AttendanceBook::class)->recap(hsDay(-14), hsDay(-1), $settings);
            expect($recap->get(hsEmployee('PGW-016')->id)->absent)->toBe(1)
                ->and($recap->get(hsEmployee('PGW-015')->id)->scheduled)->toBe(12)
                ->and($recap->sum(fn ($row) => $row->late))->toBe(3);
        });
    });

    it('cuti disetujui tampil sebagai cuti di kehadiran dan rekap', function () {
        inWorkspace($this->ws, function () {
            $settings = HrSettings::for($this->ws);
            $row = collect(app(AttendanceBook::class)->rows(hsDay(6), hsDay(6), $settings))->first(fn (AttendanceResult $r) => $r->employee->employee_number === 'PGW-018');

            expect($row->status)->toBe(AttendanceStatus::OnLeave)
                ->and($row->leave->leave_number)->toBe('CT-0002')
                ->and(app(AttendanceBook::class)->recap(hsDay(0), hsDay(13), $settings)->get(hsEmployee('PGW-018')->id)->leaveDays)->toBe(1);
        });
    });

    it('Bagian SDM mengoreksi presensi dan mencatat kehadiran manual dengan alasan; nilai lama disimpan', function () {
        [$incomplete, $absentShift] = inWorkspace($this->ws, fn () => [
            hsShift('PGW-008', -2)->attendance,
            hsShift('PGW-016', -7),
        ]);

        expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(CorrectAttendance::class)->correct($incomplete, '2027-02-13 06:50', '2027-02-13 14:05', 'Lupa presensi pulang')))
            ->toThrow(AuthorizationException::class);

        asSimRole($this->ws, SimRole::HrOfficer, function () use ($incomplete, $absentShift) {
            expect(fn () => app(CorrectAttendance::class)->correct($incomplete, '2027-02-13 06:50', '2027-02-13 14:05', ''))->toThrow(BusinessRuleException::class, 'alasan koreksi')
                ->and(fn () => app(CorrectAttendance::class)->correct($incomplete, '2027-02-13 06:50', '2027-02-13 06:00', 'Lupa presensi pulang'))->toThrow(BusinessRuleException::class, 'setelah jam masuk')
                ->and(fn () => app(CorrectAttendance::class)->correct($incomplete, '2027-02-16 06:50', null, 'Lupa presensi pulang'))->toThrow(BusinessRuleException::class, 'masa depan');

            $original = $incomplete->clock_in->format('Y-m-d H:i');
            $fixed = app(CorrectAttendance::class)->correct($incomplete, $original, '2027-02-13T14:05', 'Lupa presensi pulang, dikonfirmasi kepala ruang');

            expect($fixed->clock_out->format('Y-m-d H:i'))->toBe('2027-02-13 14:05')
                ->and($fixed->original)->toBe(['clock_in' => $original, 'clock_out' => null, 'source' => 'machine'])
                ->and($fixed->isCorrected())->toBeTrue();

            $manual = app(CorrectAttendance::class)->recordManual($absentShift, '2027-02-08 13:55', '2027-02-08 21:02', 'Mesin presensi rusak (berita acara fiktif)');
            expect($manual->source)->toBe(AttendanceSource::Manual)
                ->and(fn () => app(CorrectAttendance::class)->recordManual($absentShift, '2027-02-08 13:55', null, 'Coba lagi dicatat'))->toThrow(BusinessRuleException::class, 'sudah punya presensi');
        });

        inWorkspace($this->ws, function () {
            $settings = HrSettings::for($this->ws);
            $rows = collect(app(AttendanceBook::class)->rows(hsDay(-7), hsDay(-2), $settings));

            expect($rows->first(fn (AttendanceResult $r) => $r->employee->employee_number === 'PGW-008' && $r->shift->shift_date->isSameDay(hsDay(-2)))->status)->toBe(AttendanceStatus::OnTime)
                ->and($rows->first(fn (AttendanceResult $r) => $r->employee->employee_number === 'PGW-016' && $r->shift->shift_date->isSameDay(hsDay(-7)))->status)->toBe(AttendanceStatus::OnTime);
        });

        $log = Activity::query()->where('event', 'attendance_corrected')->sole();
        expect($log->properties['old'] ?? null)->toHaveKey('clock_out', null)
            ->and($log->properties['new']['clock_out'] ?? null)->toBe('2027-02-13 14:05')
            ->and($log->properties['reason'] ?? null)->toBe('Lupa presensi pulang, dikonfirmasi kepala ruang');
    });
});

describe('lembur dan rekap ke keuangan (U-05A → U-05B)', function () {
    it('Pegawai mengajukan lembur di luar jam dinas; Kepala Unit menyetujui dengan tarif yang dibekukan', function () {
        $submit = fn (array $data) => asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitOvertimeRequest::class)->handle($data + [
            'employee' => hsEmployee('PGW-015')->id, 'work_date' => '2027-02-14', 'reason' => 'Membantu pasien rujukan (fiktif)',
        ]));

        expect(fn () => $submit(['start_time' => '13:00', 'end_time' => '15:00']))->toThrow(BusinessRuleException::class, 'bertumpuk dengan shift Pagi')
            ->and(fn () => $submit(['start_time' => '16:00', 'end_time' => '16:45']))->toThrow(BusinessRuleException::class, 'kelipatan 30 menit')
            ->and(fn () => $submit(['start_time' => '15:00', 'end_time' => '17:00']))->toThrow(BusinessRuleException::class, 'LB-0004');

        $night = $submit(['start_time' => '22:00', 'end_time' => '01:30']);
        expect($night->overtime_number)->toBe('LB-0006')
            ->and((float) $night->hours)->toBe(3.5);

        $pending = inWorkspace($this->ws, fn () => SimOvertimeRequest::query()->where('overtime_number', 'LB-0004')->sole());
        $approved = asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecideOvertimeRequest::class)->approve($pending));

        expect($approved->status)->toBe(HrRequestStatus::Approved)
            ->and((float) $approved->hourly_rate)->toBe(35000.0)
            ->and((float) $approved->amount)->toBe(70000.0)
            ->and(fn () => asSimRole($this->ws, SimRole::Employee, fn () => app(DecideOvertimeRequest::class)->approve($night)))->toThrow(AuthorizationException::class);
    });

    it('meneruskan rekap lembur bulan lalu (RLB-) lalu menariknya ke lembar biaya IGD', function () {
        $sheetInput = fn () => [
            'sim_cost_center_id' => SimCostCenter::query()->where('code', 'PB-04')->value('id'),
            'sim_service_type_id' => simServiceType('IGD-TRIASE')->id,
            'period' => '2027-01',
            'volume_source' => 'manual',
            'volume' => 100,
            'volume_note' => 'Kasus latihan dosen',
            'lines' => [['kind' => 'direct', 'source' => 'overtime', 'description' => '', 'amount' => '']],
        ];

        expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle($sheetInput())))
            ->toThrow(BusinessRuleException::class, 'Tidak ada lembur yang diteruskan');

        expect(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-03')))->toThrow(BusinessRuleException::class, 'belum berjalan')
            ->and(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01')))->toThrow(AuthorizationException::class);

        $recap = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01'));

        expect($recap->recap_number)->toBe('RLB-0001')
            ->and($recap->period->toDateString())->toBe('2027-01-01')
            ->and((float) $recap->total_hours)->toBe(7.5)
            ->and((float) $recap->total_amount)->toBe(425000.0)
            ->and($recap->forwarder_sim_role)->toBe('hr_officer')
            ->and(collect($recap->breakdown)->pluck('cost_center_code')->all())->toBe(['PB-04'])
            ->and(collect($recap->breakdown[0]['employees'])->pluck('employee_number')->all())->toBe(['PGW-005', 'PGW-014', 'PGW-016'])
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01')))->toThrow(BusinessRuleException::class, 'belum direkap');

        inWorkspace($this->ws, fn () => expect(SimOvertimeRequest::query()->where('sim_overtime_recap_id', $recap->id)->count())->toBe(3));

        $sheet = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle($sheetInput()));
        $line = $sheet->lines()->sole();

        expect($line->source)->toBe(CostLineSource::Overtime)
            ->and((float) $line->amount)->toBe(425000.0)
            ->and($line->description)->toBe('Lembur pegawai (U-05A)')
            ->and($line->source_meta['numbers'] ?? null)->toBe(['RLB-0001'])
            ->and($line->source_meta['count'] ?? null)->toBe(3);

        // Lembur Januari yang disetujui belakangan masuk rekap berikutnya (RLB- baru) dan ikut tertarik.
        $late = asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitOvertimeRequest::class)->handle([
            'employee' => hsEmployee('PGW-019')->id, 'work_date' => '2027-01-28', 'start_time' => '14:00', 'end_time' => '16:00', 'reason' => 'Lembur susulan (fiktif)',
        ]));
        asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecideOvertimeRequest::class)->approve($late));
        $second = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01'));

        $resaved = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle($sheetInput(), $sheet));
        expect($second->recap_number)->toBe('RLB-0002')
            ->and((float) $second->total_amount)->toBe(70000.0)
            ->and((float) $resaved->lines()->sole()->amount)->toBe(495000.0)
            ->and($resaved->lines()->sole()->source_meta['numbers'] ?? null)->toBe(['RLB-0001', 'RLB-0002']);

        inWorkspace($this->ws, fn () => expect(SimOvertimeRecap::query()->count())->toBe(2));
    });
});

describe('dasbor ketenagaan', function () {
    it('merangkum sebaran pegawai, kebutuhan vs tersedia, cuti, kehadiran, dan dokumen tindak lanjut per bulan', function () {
        inWorkspace($this->ws, function () {
            $data = app(HrDashboard::class)->for(hsDay(0), HrSettings::for($this->ws));
            $igd = collect($data['employees']['units'])->firstWhere('code', 'IGD');

            expect($data['period']['start']->toDateString())->toBe('2027-02-01')
                ->and($data['employees']['active'])->toBe(28)
                ->and($data['employees']['inactive'])->toBe(1)
                ->and($igd['total'])->toBe(11)
                ->and($igd['professions'])->toBe(['Dokter umum' => 3, 'Perawat' => 8])
                ->and($data['employees']['employment']['Kontrak'])->toBe(5)
                ->and($data['workforce'])->toBe([])
                ->and($data['leave'])->toMatchArray(['submitted' => 1, 'approved' => 1, 'rejected' => 0, 'approved_days' => 1])
                ->and($data['attendance'])->toMatchArray(['scheduled' => 154, 'present' => 153, 'late' => 3, 'early' => 1, 'incomplete' => 1, 'absent' => 1, 'on_leave' => 0, 'rate' => 99.4])
                ->and($data['documents'])->toBe(['expired' => 1, 'expiring' => 3, 'pending' => 1, 'missing' => 1]);
        });

        // Lembar ABK final kasus latihan → kebutuhan 5, tersedia 3, kekurangan 2.
        asSimRole($this->ws, SimRole::HrOfficer, function () {
            $analysis = app(SaveWorkloadAnalysis::class)->handle(WorkloadCase::for($this->ws)->formData());
            app(FinalizeWorkloadAnalysis::class)->handle($analysis);
        });

        inWorkspace($this->ws, function () {
            $workforce = app(HrDashboard::class)->for(hsDay(0), HrSettings::for($this->ws))['workforce'];

            expect($workforce)->toHaveCount(1)
                ->and($workforce[0])->toMatchArray(['profession' => 'Perekam medis', 'required' => 5, 'available' => 3, 'current' => 3, 'gap' => -2]);
        });
    });
});
