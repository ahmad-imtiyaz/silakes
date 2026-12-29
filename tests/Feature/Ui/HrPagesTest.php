<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\JobDescriptionStatus;
use App\Enums\SimRole;
use App\Enums\VerificationStatus;
use App\Enums\WorkloadAnalysisStatus;
use App\Livewire\Simulation\Hr\DocumentIndex;
use App\Livewire\Simulation\Hr\EmployeeIndex;
use App\Livewire\Simulation\Hr\EmployeeShow;
use App\Livewire\Simulation\Hr\JobDescriptionShow;
use App\Livewire\Simulation\Hr\WorkloadShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/**
 * Tampilan inti U-05A (langkah 17-3): Data Pegawai & Organisasi, Analisis Jabatan, Analisis Beban Kerja,
 * Dokumen & Kompetensi, beserta cetakannya. Rancangan: docs/erd/13-u05a-sdm.md.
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

    foreach ([SimRole::UnitHead, SimRole::Executive, SimRole::FrontDesk, SimRole::FinanceOfficer] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function hrpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function hrpEmployee(SimWorkspace $ws, string $number): SimEmployee
{
    return inWorkspace($ws, fn () => SimEmployee::query()->where('employee_number', $number)->firstOrFail());
}

function hrpUnitId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimServiceUnit::query()->where('code', $code)->value('id'));
}

it('menu SDM mengikuti urutan dokumen Bu Arum dan membatasi halaman per peran', function () {
    hrpAs($this->ws, SimRole::HrOfficer);
    $this->actingAs($this->student)->get(route('sim.hr.employees', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['SDM (U-05A)', 'Data Pegawai &amp; Organisasi', 'Analisis Jabatan', 'Analisis Beban Kerja', 'Dokumen &amp; Kompetensi', 'Bersama'], false)
        ->assertDontSee('Keuangan (U-05B)')
        ->assertSee(['Tambah pegawai', 'PGW-017', 'Cetak daftar per unit']);

    // Kepala Unit membaca semua halaman SDM tanpa tombol ubah.
    hrpAs($this->ws, SimRole::UnitHead);
    $this->actingAs($this->student)->get(route('sim.hr.employees', $this->ws))->assertOk()->assertDontSee('Tambah pegawai');
    $this->actingAs($this->student)->get(route('sim.hr.documents', $this->ws))->assertOk()->assertDontSee('Catat dokumen');
    $this->actingAs($this->student)->get(route('sim.hr.jobs', $this->ws))->assertOk()->assertDontSee('Susun uraian jabatan');
    $this->actingAs($this->student)->get(route('sim.hr.workloads', $this->ws))->assertOk()->assertDontSee('Susun dari kasus latihan');
    $this->actingAs($this->student)->get(route('sim.hr.job.create', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.hr.workload.create', $this->ws))->assertForbidden();

    // Pimpinan: hanya Analisis Jabatan & Analisis Beban Kerja.
    hrpAs($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.hr.jobs', $this->ws))->assertOk()->assertSee('UJ-0001')
        ->assertSee('Analisis Beban Kerja')->assertDontSee('Data Pegawai &amp; Organisasi', false);
    $this->actingAs($this->student)->get(route('sim.hr.workloads', $this->ws))->assertOk();
    foreach (['sim.hr.employees', 'sim.hr.documents', 'sim.hr.employees.print', 'sim.hr.documents.print'] as $route) {
        $this->actingAs($this->student)->get(route($route, $this->ws))->assertForbidden();
    }

    // Petugas loket dan Bagian Keuangan tidak membuka menu SDM.
    foreach ([SimRole::FrontDesk, SimRole::FinanceOfficer] as $role) {
        hrpAs($this->ws, $role);
        foreach (['sim.hr.employees', 'sim.hr.jobs', 'sim.hr.workloads', 'sim.hr.documents'] as $route) {
            $this->actingAs($this->student)->get(route($route, $this->ws))->assertForbidden();
        }
    }

    // Dosen pengampu membaca semuanya, termasuk cetakan.
    foreach (['sim.hr.employees', 'sim.hr.jobs', 'sim.hr.workloads', 'sim.hr.documents', 'sim.hr.employees.print', 'sim.hr.documents.print'] as $route) {
        $this->actingAs($this->lecturer)->get(route($route, $this->ws))->assertOk();
    }
    $this->actingAs($this->lecturer)->get(route('sim.hr.employees', $this->ws))->assertDontSee('Tambah pegawai');

    // Data Induk › Pegawai tetap baca saja dan menautkan ke menu SDM.
    hrpAs($this->ws, SimRole::HrOfficer);
    $this->actingAs($this->student)->get(route('sim.master', [$this->ws, 'tab' => 'pegawai']))->assertOk()->assertSee('Buka Data Pegawai &amp; Organisasi', false);
});

it('Bagian SDM menambah dan mengubah pegawai lewat formulir; tab Organisasi merangkum unit, pusat biaya, dan profesi', function () {
    hrpAs($this->ws, SimRole::HrOfficer);

    Livewire::actingAs($this->student)->test(EmployeeIndex::class, ['workspace' => $this->ws])
        ->call('openEmployeeForm')
        ->set('formNumber', 'pgw-040')
        ->set('formName', 'Rizky Maulana (fiktif)')
        ->set('formProfession', 'Perekam medis')
        ->set('formPosition', 'Perekam Medis Pelaksana')
        ->set('formUnit', (string) hrpUnitId($this->ws, 'RM'))
        ->set('formEmploymentType', 'contract')
        ->set('formStartedOn', '2027-02-01')
        ->set('formOvertimeRate', '30000')
        ->call('saveEmployee')
        ->assertHasNoErrors()
        ->assertDispatched('toast-show');

    $new = hrpEmployee($this->ws, 'PGW-040');
    expect(inWorkspace($this->ws, fn () => $new->costCenter->code))->toBe('PB-09');

    // Detail pegawai: ubah jadi tidak aktif; dokumen wajib (ijazah, STR, SIP, kontrak) belum ada.
    Livewire::actingAs($this->student)->test(EmployeeShow::class, ['workspace' => $this->ws, 'employee' => $new->id])
        ->assertSee(['Wajib belum ada', 'Kontrak kerja · catat', 'Belum ada uraian jabatan'])
        ->call('openEmployeeForm', $new->id)
        ->assertSet('formNumber', 'PGW-040')
        ->set('formActive', false)
        ->call('saveEmployee')
        ->assertHasNoErrors();
    expect($new->refresh()->is_active)->toBeFalse();

    Livewire::actingAs($this->student)->test(EmployeeIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'organisasi')
        ->assertSee(['Unit Rekam Medis', 'Perekam medis: 3', 'Tidak aktif: 2', 'Instalasi Gawat Darurat', 'Perawat: 8']);

    // Nomor ganda ditolak dengan pesan.
    Livewire::actingAs($this->student)->test(EmployeeIndex::class, ['workspace' => $this->ws])
        ->call('openEmployeeForm')
        ->set('formNumber', 'PGW-001')->set('formName', 'X (fiktif)')->set('formProfession', 'Perawat')
        ->set('formUnit', (string) hrpUnitId($this->ws, 'IGD'))->set('formStartedOn', '2026-01-01')
        ->call('saveEmployee')
        ->assertDispatched('toast-show');
    expect(inWorkspace($this->ws, fn () => SimEmployee::query()->count()))->toBe(30);
});

it('Dokumen & Kompetensi menampilkan pengingat, dokumen wajib belum ada, lalu mencatat dan memverifikasi dokumen', function () {
    hrpAs($this->ws, SimRole::HrOfficer);
    $nurse = hrpEmployee($this->ws, 'PGW-017');

    $page = Livewire::actingAs($this->student)->test(DocumentIndex::class, ['workspace' => $this->ws])
        ->set('filter', 'pengingat')
        ->assertSee(['SIP-FIKTIF/RSSB/017', 'Kedaluwarsa'])
        ->assertSee(['Sertifikat BTCLS', 'Segera berakhir', 'Catat pengganti'])
        ->set('filter', 'wajib')
        ->assertSee(['PGW-019', 'Kontrak kerja · catat'])
        ->set('filter', 'menunggu')
        ->assertSee('PGW-021');

    $page->call('openDocumentForm', $nurse->id, 'sip')
        ->assertSet('docType', 'sip')
        ->set('docNumber', 'SIP-BARU/017')
        ->set('docIssuedOn', '2027-02-14')
        ->set('docExpiresOn', '2032-02-14')
        ->call('recordDocument')
        ->assertHasNoErrors()
        ->assertSee('SIP-BARU/017');

    $document = inWorkspace($this->ws, fn () => SimEmployeeDocument::query()->where('number', 'SIP-BARU/017')->sole());
    expect($document->verification_status)->toBe(VerificationStatus::Pending);

    $page->call('openRejectDocument', $document->id)
        ->set('decisionNote', '')
        ->call('rejectDocument')
        ->assertHasErrors('decisionNote')
        ->call('openVerifyDocument', $document->id)
        ->call('verifyDocument')
        ->assertHasNoErrors();
    expect($document->refresh()->verification_status)->toBe(VerificationStatus::Verified);

    // SIP lama tidak lagi diingatkan karena sudah diganti.
    Livewire::actingAs($this->student)->test(DocumentIndex::class, ['workspace' => $this->ws])
        ->set('filter', 'pengingat')
        ->assertDontSee('SIP-FIKTIF/RSSB/017');

    $this->actingAs($this->student)->get(route('sim.hr.documents.print', [$this->ws, 'saringan' => 'wajib']))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Wajib belum ada', 'PGW-019', 'Kontrak kerja']);
    $this->actingAs($this->student)->get(route('sim.hr.documents.print', $this->ws))
        ->assertOk()->assertSee(['Register Dokumen Pegawai', 'SIP-BARU/017', 'Diganti dokumen baru']);
});

it('uraian jabatan disusun Bagian SDM, diajukan, disetujui Pimpinan, lalu dibuat versi baru', function () {
    hrpAs($this->ws, SimRole::HrOfficer);
    $create = Livewire::actingAs($this->student)->test(JobDescriptionShow::class, ['workspace' => $this->ws])
        ->set('position', 'Perekam Medis Pelaksana')
        ->set('unit', (string) hrpUnitId($this->ws, 'RM'))
        ->set('purpose', 'Mengelola rekam medis pasien agar lengkap, akurat, dan aman.')
        ->set('duties', "Menyediakan dan mengembalikan berkas\nAssembling dan analisis kelengkapan")
        ->set('responsibilities', 'Kelengkapan berkas')
        ->set('outputs', 'Berkas rekam medis lengkap')
        ->set('competencies', 'Klasifikasi dan kodefikasi penyakit')
        ->set('qualifications', "D3 Rekam Medis\nSTR dan SIP berlaku")
        ->set('effectiveFrom', '2027-03-01')
        ->call('submit')
        ->assertHasNoErrors();

    $job = inWorkspace($this->ws, fn () => SimJobDescription::query()->where('position', 'Perekam Medis Pelaksana')->sole());
    expect($job->status)->toBe(JobDescriptionStatus::Submitted)
        ->and($job->duties)->toHaveCount(2);
    $create->assertRedirect(route('sim.hr.job', [$this->ws, $job->id]));

    // Bagian SDM tidak melihat tombol setujui; Pimpinan melihat dan menyetujui.
    Livewire::actingAs($this->student)->test(JobDescriptionShow::class, ['workspace' => $this->ws, 'job' => $job->id])
        ->assertSee('Menunggu persetujuan Pimpinan')->assertDontSee('openApprove');

    hrpAs($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.hr.jobs', $this->ws))->assertSee('1 uraian jabatan menunggu persetujuan Anda');
    Livewire::actingAs($this->student)->test(JobDescriptionShow::class, ['workspace' => $this->ws, 'job' => $job->id])
        ->assertSee(['Tolak', 'Setujui', 'D3 Rekam Medis'])
        ->call('openReject')
        ->call('reject')
        ->assertHasErrors('decisionNote')
        ->call('openApprove')
        ->set('decisionNote', 'Sesuai kebutuhan unit')
        ->call('approve')
        ->assertHasNoErrors()
        ->assertSee('Akan berlaku');
    expect($job->refresh()->status)->toBe(JobDescriptionStatus::Approved);

    hrpAs($this->ws, SimRole::HrOfficer);
    Livewire::actingAs($this->student)->test(JobDescriptionShow::class, ['workspace' => $this->ws, 'job' => $job->id])
        ->assertDontSee('Simpan draf')
        ->assertSee(['Buat versi baru', 'Riwayat versi'])
        ->call('revise')
        ->assertHasNoErrors();

    $revision = inWorkspace($this->ws, fn () => SimJobDescription::query()->where('version', 2)->sole());
    expect($revision->status)->toBe(JobDescriptionStatus::Draft)
        ->and($revision->effective_from->toDateString())->toBe('2027-03-02');

    $this->actingAs($this->student)->get(route('sim.hr.job.print', [$this->ws, $job->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Uraian Jabatan', 'Perekam Medis Pelaksana', 'Tujuan jabatan', 'Kualifikasi', 'Disetujui (Pimpinan)']);
});

it('lembar ABK dari kasus latihan menampilkan hitungan langsung, dihitung ulang saat angka berubah, lalu difinalisasi', function () {
    hrpAs($this->ws, SimRole::HrOfficer);

    // Kasus latihan tidak membocorkan jawaban.
    $this->actingAs($this->student)->get(route('sim.hr.workloads', $this->ws))
        ->assertOk()->assertSee(['Kasus latihan dari paket data', 'Penyediaan dan pengembalian berkas', '31.680', 'Susun dari kasus latihan'])
        ->assertDontSee('5 orang');

    $page = Livewire::withQueryParams(['kasus' => 1])->actingAs($this->student)->test(WorkloadShow::class, ['workspace' => $this->ws])
        ->assertSet('profession', 'Perekam medis')
        ->assertSee(['220 hari', '79.200 menit', '15.840', '20%', '1,25', '5,00', 'dibulatkan 5 orang', 'tambah 2']);

    // Hitung ulang: volume naik → 6,25 → 6 orang; FTP ≥ 100% ditampilkan sebagai peringatan.
    $page->set('activities.0.volume', '47520')->assertSee(['6,25', 'dibulatkan 6 orang', 'tambah 3'])
        ->set('activities.0.volume', '31680')
        ->set('activities.4.volume', '1000')->assertSee('FTP ≥ 100%')
        ->set('activities.4.volume', '12')
        ->call('finalize')
        ->assertHasNoErrors();

    $analysis = inWorkspace($this->ws, fn () => SimWorkloadAnalysis::query()->sole());
    expect($analysis->status)->toBe(WorkloadAnalysisStatus::Final)
        ->and($analysis->available_staff)->toBe(3)
        ->and($analysis->proposed_change)->toBe(2);

    Livewire::actingAs($this->student)->test(WorkloadShow::class, ['workspace' => $this->ws, 'analysis' => $analysis->id])
        ->assertDontSee('Simpan draf')
        ->assertSee(['Final', 'tambah 2 orang', 'Penyusunan laporan bulanan']);

    $this->actingAs($this->student)->get(route('sim.hr.workloads', $this->ws))->assertSee(['ABK-0001', '5 orang', 'tambah 2']);
    $this->actingAs($this->student)->get(route('sim.hr.workload.print', [$this->ws, $analysis->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Lembar Perhitungan', '79.200 menit', 'saat finalisasi', 'Tambah 2 orang']);

    // Kepala Unit dan Pimpinan melihat lembar tanpa tombol ubah.
    hrpAs($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.hr.workload', [$this->ws, $analysis->id]))->assertOk()->assertDontSee('Finalisasi');
});

it('usulan tenaga yang berbeda dari hitungan wajib berketerangan saat finalisasi', function () {
    hrpAs($this->ws, SimRole::HrOfficer);

    Livewire::withQueryParams(['kasus' => 1])->actingAs($this->student)->test(WorkloadShow::class, ['workspace' => $this->ws])
        ->set('proposedChange', '1')
        ->call('finalize')
        ->assertDispatched('toast-show');

    $analysis = inWorkspace($this->ws, fn () => SimWorkloadAnalysis::query()->sole());
    expect($analysis->status)->toBe(WorkloadAnalysisStatus::Draft);

    Livewire::actingAs($this->student)->test(WorkloadShow::class, ['workspace' => $this->ws, 'analysis' => $analysis->id])
        ->assertSet('proposedChange', '1')
        ->set('proposalNote', 'Satu posisi diisi lewat alih tugas internal.')
        ->call('finalize')
        ->assertHasNoErrors();
    expect($analysis->refresh()->proposed_change)->toBe(1);
});

it('daftar pegawai per unit dicetak dengan label simulasi dan pengelompokan unit', function () {
    hrpAs($this->ws, SimRole::UnitHead);

    $this->actingAs($this->student)->get(route('sim.hr.employees.print', [$this->ws, 'status' => 'aktif']))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Daftar Pegawai per Unit', 'pegawai aktif', 'Instalasi Gawat Darurat', 'Unit Rekam Medis', 'PGW-017'])
        ->assertDontSee('PGW-022');
});
