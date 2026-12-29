<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\HrRequestStatus;
use App\Enums\ShiftStatus;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Finance\CostSheetShow;
use App\Livewire\Simulation\Hr\AttendanceIndex;
use App\Livewire\Simulation\Hr\EmployeeShow;
use App\Livewire\Simulation\Hr\HrDashboardIndex;
use App\Livewire\Simulation\Hr\ScheduleIndex;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftType;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/**
 * Tampilan lanjutan U-05A (langkah 17-5): Jadwal & Shift; Kehadiran, Cuti & Lembur; Dasbor Ketenagaan;
 * tombol tarik lembur di lembar biaya U-05B; kunci jawaban & hasil kerja. Rancangan: docs/erd/13-u05a-sdm.md.
 * Tanggal muat Senin 15 Feb 2027 09.00 (hari ke-0).
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::HrOfficer]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::UnitHead, SimRole::Employee, SimRole::Executive, SimRole::FrontDesk, SimRole::FinanceOfficer] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function hspAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function hspEmployee(SimWorkspace $ws, string $number): SimEmployee
{
    return inWorkspace($ws, fn () => SimEmployee::query()->where('employee_number', $number)->firstOrFail());
}

function hspShift(SimWorkspace $ws, string $number, string $date): SimShift
{
    return inWorkspace($ws, fn () => SimShift::query()->where('sim_employee_id', hspEmployee($ws, $number)->id)
        ->whereDate('shift_date', $date)->where('status', '!=', ShiftStatus::Replaced->value)->sole());
}

function hspTypeId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimShiftType::query()->where('code', $code)->value('id'));
}

/** @return array<string, array{expected: string, actual: string, status: string}> */
function hspAnswerRows(SimWorkspace $ws): array
{
    return collect((new AnswerKey($ws->refresh()))->checks())
        ->where('unit', 'U-05A')
        ->keyBy('title')
        ->map(fn (array $row) => ['expected' => $row['expected'], 'actual' => $row['actual'], 'status' => $row['status']])
        ->all();
}

it('menu SDM lengkap mengikuti urutan dokumen Bu Arum dan membatasi halaman per peran', function () {
    hspAs($this->ws, SimRole::HrOfficer);
    $this->actingAs($this->student)->get(route('sim.hr.schedule', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Data Pegawai &amp; Organisasi', 'Analisis Jabatan', 'Analisis Beban Kerja', 'Jadwal &amp; Shift', 'Kehadiran, Cuti &amp; Lembur', 'Dokumen &amp; Kompetensi', 'Dasbor Ketenagaan'], false)
        ->assertSee(['Fitri Handayani (fiktif)', 'Tugaskan', 'Cetak jadwal dinas']);
    $this->actingAs($this->student)->get(route('sim.hr.attendance', $this->ws))->assertOk()->assertSee('Koreksi')->assertDontSee('Ajukan cuti');
    $this->actingAs($this->student)->get(route('sim.hr.dashboard', $this->ws))->assertOk();

    // Pegawai: melihat jadwal dan kehadiran, mengajukan cuti/lembur; tidak membuka pegawai & dasbor.
    hspAs($this->ws, SimRole::Employee);
    $this->actingAs($this->student)->get(route('sim.hr.schedule', $this->ws))->assertOk()->assertDontSee('Tugaskan');
    $this->actingAs($this->student)->get(route('sim.hr.attendance', $this->ws))->assertOk()->assertSee(['Ajukan cuti', 'Ajukan lembur'])->assertDontSee('Catat manual');
    $this->actingAs($this->student)->get(route('sim.hr.dashboard', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.hr.employees', $this->ws))->assertForbidden();

    // Pimpinan: hanya dasbor (plus jabatan & ABK); Petugas Loket tidak membuka menu SDM.
    hspAs($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.hr.dashboard', $this->ws))->assertOk()->assertSee('Laporan SDM per periode');
    $this->actingAs($this->student)->get(route('sim.hr.schedule', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.hr.attendance', $this->ws))->assertForbidden();
    hspAs($this->ws, SimRole::FrontDesk);
    $this->actingAs($this->student)->get(route('sim.hr.schedule', $this->ws))->assertForbidden();

    // Dosen membaca tanpa tombol ubah.
    $this->actingAs($this->lecturer)->get(route('sim.hr.schedule', $this->ws))->assertOk()->assertDontSee('Tugaskan');
    $this->actingAs($this->lecturer)->get(route('sim.hr.dashboard', $this->ws))->assertOk();
});

it('jadwal dinas menandai benturan, daftar kekosongan, lalu menugaskan dan menunjuk pengganti', function () {
    hspAs($this->ws, SimRole::UnitHead);

    $page = Livewire::actingAs($this->student)->test(ScheduleIndex::class, ['workspace' => $this->ws])
        ->assertSet('week', '2027-02-15')
        ->assertSee(['Instalasi Gawat Darurat', 'Fitri Handayani (fiktif)', 'B-4: ', 'SIP tidak berlaku', 'Hadi Susanto (fiktif)', 'B-2: ', 'CT-0002'])
        ->set('tab', 'kekosongan')
        ->assertSee(['Rab, 17 Feb 2027', 'Belum ada yang ditugaskan', 'Perlu pengganti'], false);

    // Penugasan berbenturan ditolak (pesan B-1), penugasan sah mengisi kekosongan Malam hari ke-2.
    $page->call('openAssign', hspTypeId($this->ws, 'M'), 2)
        ->assertSee('Tugaskan pegawai')
        ->set('assignEmployee', (string) hspEmployee($this->ws, 'PGW-005')->id)
        ->call('assign');
    expect(inWorkspace($this->ws, fn () => SimShift::query()->whereDate('shift_date', '2027-02-17')->where('sim_employee_id', hspEmployee($this->ws, 'PGW-005')->id)->count()))->toBe(1);

    $page->set('assignEmployee', (string) hspEmployee($this->ws, 'PGW-016')->id)->call('assign')->assertHasNoErrors();
    expect(hspShift($this->ws, 'PGW-016', '2027-02-17')->status)->toBe(ShiftStatus::Assigned);

    // Jebakan leave_conflict: shift PGW-018 hari ke-6 diganti calon pertama.
    $conflict = hspShift($this->ws, 'PGW-018', '2027-02-21');
    $page->call('openReplace', $conflict->id)
        ->assertSee(['Tunjuk pengganti', 'B-2: ', 'tidak bertugas hari itu'])
        ->set('replaceEmployee', (string) hspEmployee($this->ws, 'PGW-016')->id)
        ->call('replace');

    expect($conflict->refresh()->status)->toBe(ShiftStatus::Replaced)
        ->and(inWorkspace($this->ws, fn () => $conflict->replacement->employee->employee_number))->toBe('PGW-016');

    // Hapus penugasan yang belum lewat.
    $new = hspShift($this->ws, 'PGW-016', '2027-02-17');
    $page->call('openRemove', $new->id)->call('remove');
    expect(inWorkspace($this->ws, fn () => SimShift::query()->find($new->id)))->toBeNull();

    $this->actingAs($this->student)->get(route('sim.hr.schedule.print', [$this->ws, 'unit' => $conflict->sim_service_unit_id, 'minggu' => '2027-02-15']))
        ->assertOk()->assertSee(['Jadwal Dinas', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Fitri Handayani (fiktif)', '(B-4)', 'Kepala Unit (peran simulasi)']);
    $this->actingAs($this->student)->get(route('sim.hr.schedule.print', [$this->ws, 'minggu' => '2027-02-15', 'jenis' => 'kekosongan']))
        ->assertOk()->assertSee(['Daftar Kekosongan Shift', 'Rab, 17 Feb 2027']);
});

it('bukti praktik: Pegawai mengajukan cuti, Kepala Unit menyetujui, shift masuk daftar perlu pengganti', function () {
    // Pegawai memilih nama pegawai fiktif; sisa cuti tahunan ditampilkan.
    hspAs($this->ws, SimRole::Employee);
    Livewire::actingAs($this->student)->test(AttendanceIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'cuti')
        ->assertSee(['CT-0003', 'Bagus Prakoso (fiktif)', 'Menunggu persetujuan'])
        ->assertDontSee('Setujui cuti')
        ->call('openLeaveForm')
        ->set('leaveEmployee', (string) hspEmployee($this->ws, 'PGW-015')->id)
        ->assertSee('Sisa cuti tahunan 2027:')
        ->assertSee('9 dari 12 hari')
        ->set('leaveStart', '2027-03-01')->set('leaveEnd', '2027-03-03')->set('leaveReason', 'Urusan keluarga (fiktif)')
        ->call('submitLeave')
        ->assertHasNoErrors();

    expect(inWorkspace($this->ws, fn () => SimLeaveRequest::query()->where('leave_number', 'CT-0004')->sole()->requester_sim_role))->toBe('employee');

    hspAs($this->ws, SimRole::UnitHead);
    $leave = inWorkspace($this->ws, fn () => SimLeaveRequest::query()->where('leave_number', 'CT-0003')->sole());
    Livewire::actingAs($this->student)->test(AttendanceIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'cuti')
        ->call('openApproveLeave', $leave->id)
        ->assertSee(['2 penugasan akan menjadi', 'Kam, 18 Feb 2027', 'Jum, 19 Feb 2027', 'Sisa cuti tahunan sebelum pengajuan ini'])
        ->call('approveLeave');

    expect($leave->refresh()->status)->toBe(HrRequestStatus::Approved)
        ->and(inWorkspace($this->ws, fn () => SimShift::query()->where('sim_leave_request_id', $leave->id)->where('status', ShiftStatus::NeedsReplacement->value)->count()))->toBe(2);

    $rows = hspAnswerRows($this->ws);
    expect($rows['Bukti praktik: cuti Bagus Prakoso (fiktif) (PGW-014)']['status'])->toBe('pending')
        ->and($rows['Bukti praktik: cuti Bagus Prakoso (fiktif) (PGW-014)']['actual'])->toBe('CT-0003 disetujui; 0 dari 2 shift sudah diganti');

    // Isi kedua shift lewat daftar kekosongan.
    hspAs($this->ws, SimRole::HrOfficer);
    $page = Livewire::actingAs($this->student)->test(ScheduleIndex::class, ['workspace' => $this->ws])->set('tab', 'kekosongan');
    foreach (['2027-02-18' => 'PGW-016', '2027-02-19' => 'PGW-015'] as $date => $replacement) {
        $page->call('openReplace', hspShift($this->ws, 'PGW-014', $date)->id)
            ->assertSee('karena cuti CT-0003 disetujui')
            ->set('replaceEmployee', (string) hspEmployee($this->ws, $replacement)->id)
            ->call('replace');
    }

    expect(hspAnswerRows($this->ws)['Bukti praktik: cuti Bagus Prakoso (fiktif) (PGW-014)']['status'])->toBe('match');
});

it('kehadiran dicocokkan dengan jadwal; Bagian SDM mengoreksi dan mencatat manual dengan alasan', function () {
    hspAs($this->ws, SimRole::HrOfficer);
    $incomplete = inWorkspace($this->ws, fn () => hspShift($this->ws, 'PGW-008', '2027-02-13')->attendance);
    $absent = hspShift($this->ws, 'PGW-016', '2027-02-08');

    $page = Livewire::actingAs($this->student)->test(AttendanceIndex::class, ['workspace' => $this->ws])
        ->assertSet('from', '2027-02-09')->assertSet('to', '2027-02-15')
        ->set('status', 'late')
        ->assertSee(['Nita Ramadhani (fiktif)', 'Terlambat 25 mnt'])
        ->set('status', 'tindak')
        ->assertSee(['Dina Puspita (fiktif)', 'Presensi tidak lengkap'])
        ->assertDontSee('Nita Ramadhani (fiktif)')
        ->call('openCorrection', $incomplete->id)
        ->assertSee('Koreksi presensi')
        ->set('clockOut', '2027-02-13T14:05')
        ->set('correctionReason', 'Lupa presensi pulang, dikonfirmasi kepala ruang')
        ->call('saveAttendance')
        ->assertHasNoErrors();

    expect($incomplete->refresh()->clock_out->format('H:i'))->toBe('14:05')
        ->and($incomplete->original['clock_out'])->toBeNull();

    $page->set('from', '2027-02-08')->set('status', 'absent')
        ->assertSee('Teguh Santoso (fiktif)')
        ->call('openManual', $absent->id)
        ->set('correctionReason', 'Mesin presensi rusak (berita acara fiktif)')
        ->call('saveAttendance')
        ->assertHasNoErrors();

    expect(inWorkspace($this->ws, fn () => SimEmployeeAttendance::query()->where('sim_shift_id', $absent->id)->sole()->source->value))->toBe('manual')
        ->and(hspAnswerRows($this->ws)['Presensi tidak lengkap 13 Feb 2027 (Dina Puspita (fiktif))']['status'])->toBe('match');

    $this->actingAs($this->student)->get(route('sim.hr.attendance.print', [$this->ws, 'mulai' => '2027-02-01', 'sampai' => '2027-02-28']))
        ->assertOk()->assertSee(['Rekap Hadir, Cuti, dan Lembur', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Rekap per pegawai', 'CT-0002', 'LB-0004']);
    $csv = $this->actingAs($this->student)->get(route('sim.hr.attendance.export', [$this->ws, 'csv', 'mulai' => '2027-02-01', 'sampai' => '2027-02-15']));
    $csv->assertOk();
    expect($csv->streamedContent())->toContain('DATA SIMULASI – BUKAN DATA PASIEN NYATA')->toContain('Rekap per pegawai');
});

it('lembur disetujui diteruskan ke keuangan (RLB-) lalu ditarik ke lembar biaya IGD', function () {
    hspAs($this->ws, SimRole::UnitHead);
    $pending = inWorkspace($this->ws, fn () => SimOvertimeRequest::query()->where('overtime_number', 'LB-0004')->sole());
    Livewire::actingAs($this->student)->test(AttendanceIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'lembur')
        ->call('openApproveOvertime', $pending->id)
        ->assertSee(['2 jam × tarif Rp35.000/jam', 'Rp70.000'])
        ->call('approveOvertime');
    expect((float) $pending->refresh()->amount)->toBe(70000.0);

    // Bagian Keuangan belum bisa menarik lembur sebelum rekap diteruskan.
    hspAs($this->ws, SimRole::FinanceOfficer);
    $center = inWorkspace($this->ws, fn () => SimCostCenter::query()->where('code', 'PB-04')->value('id'));
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->set('costCenter', (string) $center)->set('period', '2027-01')
        ->call('addOvertime')
        ->assertCount('lines', 1);

    hspAs($this->ws, SimRole::HrOfficer);
    Livewire::actingAs($this->student)->test(AttendanceIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'rekap')->set('month', '2027-01')
        ->assertSee(['Rekap lembur disetujui untuk keuangan', 'LB-0001', 'Rp425.000', 'Teruskan ke keuangan'])
        ->call('openForward')
        ->call('forward')
        ->assertSee(['RLB-0001', 'Tidak ada lembur disetujui yang belum direkap']);

    $recap = inWorkspace($this->ws, fn () => SimOvertimeRecap::query()->sole());
    expect((float) $recap->total_amount)->toBe(425000.0)
        ->and(hspAnswerRows($this->ws)['Rekap lembur Januari 2027 diteruskan ke keuangan']['status'])->toBe('match');

    $this->actingAs($this->student)->get(route('sim.hr.overtime-recap.print', [$this->ws, $recap->id]))
        ->assertOk()->assertSee(['Rekap Lembur Disetujui', 'RLB-0001', 'Rp425.000', 'Bagian Keuangan (peran simulasi)', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA']);

    hspAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->set('costCenter', (string) $center)->set('period', '2027-01')
        ->call('addOvertime')
        ->assertSee(['Lembur disetujui (U-05A)', 'Dari rekap lembur Bagian SDM RLB-0001', 'Rp425.000'])
        ->call('addOvertime')
        ->assertCount('lines', 2);
});

it('dasbor ketenagaan, laporan SDM per periode, detail pegawai, dan kartu hasil kerja', function () {
    hspAs($this->ws, SimRole::Executive);
    Livewire::actingAs($this->student)->test(HrDashboardIndex::class, ['workspace' => $this->ws])
        ->assertSet('month', '2027-02')
        ->assertSee(['Pegawai aktif', '27', 'Belum ada lembar ABK final', 'Sebaran pegawai aktif per unit dan profesi', 'Dokumen yang memerlukan tindak lanjut', 'Persen hadir'])
        ->assertDontSee('Catat dokumen');

    $this->actingAs($this->student)->get(route('sim.hr.dashboard.print', [$this->ws, 'bulan' => '2027-02']))
        ->assertOk()->assertSee(['Laporan SDM per Periode', 'Februari 2027', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Pimpinan (peran simulasi)']);
    $this->actingAs($this->student)->get(route('sim.hr.dashboard.export', [$this->ws, 'xlsx', 'bulan' => '2027-02']))->assertOk()->assertDownload();

    hspAs($this->ws, SimRole::HrOfficer);
    Livewire::actingAs($this->student)->test(EmployeeShow::class, ['workspace' => $this->ws, 'employee' => hspEmployee($this->ws, 'PGW-015')->id])
        ->assertSee(['Jadwal dinas 14 hari ke depan', 'Sisa cuti tahunan 2027: 9 dari 12 hari', 'CT-0001', 'LB-0004']);

    // Hasil kerja: cuti/lembur diputuskan dihitung dari keputusan cuti dan lembur.
    hspAs($this->ws, SimRole::UnitHead);
    $page = Livewire::actingAs($this->student)->test(AttendanceIndex::class, ['workspace' => $this->ws])->set('tab', 'lembur');
    $page->call('openRejectOvertime', inWorkspace($this->ws, fn () => SimOvertimeRequest::query()->where('overtime_number', 'LB-0004')->value('id')))
        ->set('otDecisionNote', 'Pekerjaan bisa diselesaikan shift berikutnya')
        ->call('rejectOvertime');
    $page->set('tab', 'cuti')
        ->call('openApproveLeave', inWorkspace($this->ws, fn () => SimLeaveRequest::query()->where('leave_number', 'CT-0003')->value('id')))
        ->call('approveLeave');

    $outputs = collect((new WorkSummary($this->ws->refresh()))->outputs())->pluck('value', 'label');
    expect($outputs['Cuti/lembur diputuskan (U-05A)'])->toBe(2)
        ->and($outputs['Rekap lembur diteruskan (U-05A)'])->toBe(0)
        ->and($outputs['Uraian jabatan disetujui (U-05A)'])->toBe(0);
});

it('kunci jawaban U-05A menyandingkan hasil yang diharapkan dengan data kelompok', function () {
    $rows = hspAnswerRows($this->ws);

    expect(array_keys($rows))->toBe([
        'Lembar ABK Perekam medis Unit Rekam Medis',
        'Uraian jabatan Perekam Medis Pelaksana',
        'Bukti praktik: cuti Bagus Prakoso (fiktif) (PGW-014)',
        'Kekosongan shift Malam Instalasi Gawat Darurat 17 Feb 2027',
        'Jebakan: SIP kedaluwarsa Fitri Handayani (fiktif) (PGW-017)',
        'Jebakan: cuti disetujui Hadi Susanto (fiktif) tetapi jadwal 21 Feb 2027 belum diperbarui',
        'Presensi tidak lengkap 13 Feb 2027 (Dina Puspita (fiktif))',
        'Rekap lembur Januari 2027 diteruskan ke keuangan',
        // Pengembangan U-05A (langkah 23-5): siklus pegawai.
        'Rekrutmen Perekam Medis Pelaksana Unit Rekam Medis dari lembar ABK',
        'Jebakan: pelamar tanpa STR dan berijazah bidang lain (PLM-0003, PLM-0005)',
        'Orientasi ORT-0001 Putri Anggraeni (fiktif)',
        'Pelatihan BTCLS untuk kebutuhan P-1 (PGW-016 & PGW-029)',
        'Kredensial Laras Wening (fiktif) (PGW-021)',
        'Rekredensial dr. Fajar Nugroho (fiktif) (SPK berakhir 45 hari lagi)',
        'Penilaian kinerja Teguh Santoso (fiktif) (PGW-016)',
        'Rotasi Nita Ramadhani (fiktif) ke Poli Anak',
        'Pengunduran diri Eko Saputro (fiktif) (PGW-020)',
    ])
        ->and(collect($rows)->pluck('status')->unique()->values()->all())->toBe(['pending'])
        ->and($rows['Lembar ABK Perekam medis Unit Rekam Medis']['expected'])->toBe('Kebutuhan 5 orang, tersedia 3, selisih -2')
        ->and($rows['Jebakan: SIP kedaluwarsa Fitri Handayani (fiktif) (PGW-017)']['actual'])->toContain('masih berbenturan B-4')
        ->and(collect((new AnswerKey($this->ws))->checks())->where('status', 'manual')->pluck('title')->filter(fn ($t) => str_contains($t, 'leave_conflict') || str_contains($t, 'expired_license'))->all())->toBe([]);

    // Kekosongan diisi → sesuai.
    hspAs($this->ws, SimRole::UnitHead);
    Livewire::actingAs($this->student)->test(ScheduleIndex::class, ['workspace' => $this->ws])
        ->call('openAssign', hspTypeId($this->ws, 'M'), 2)
        ->set('assignEmployee', (string) hspEmployee($this->ws, 'PGW-016')->id)
        ->call('assign');

    expect(hspAnswerRows($this->ws)['Kekosongan shift Malam Instalasi Gawat Darurat 17 Feb 2027']['status'])->toBe('match');
});
