<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Hr\DecideJobDescription;
use App\Actions\Simulation\Hr\FinalizeWorkloadAnalysis;
use App\Actions\Simulation\Hr\SaveJobDescription;
use App\Actions\Simulation\Hr\SaveWorkloadAnalysis;
use App\Actions\Simulation\Hr\SubmitJobDescription;
use App\Enums\OrientationItemCategory;
use App\Enums\OrientationStatus;
use App\Enums\SimRole;
use App\Enums\StaffRequestStatus;
use App\Enums\TrainingStatus;
use App\Grading\AnswerKey;
use App\Livewire\Simulation\Hr\OrientationShow;
use App\Livewire\Simulation\Hr\StaffRequestShow;
use App\Livewire\Simulation\Hr\TrainingIndex;
use App\Livewire\Simulation\Hr\TrainingShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimTraining;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\WorkloadCase;
use Livewire\Livewire;

/**
 * Tampilan U-05A pengembangan bagian pertama (langkah 23-3): Rekrutmen, Orientasi, Pelatihan beserta
 * cetakannya, dan tombol "Buat permintaan tenaga" di lembar ABK. Rancangan: docs/erd/19-u05a-pengembangan.md.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::HrOfficer]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();

    foreach ([SimRole::UnitHead, SimRole::Executive, SimRole::Employee, SimRole::FinanceOfficer] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    $this->actingAs($this->student);
});

function hdpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function hdpApplicantId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimApplicant::query()->where('applicant_code', $code)->value('id'));
}

/** Lembar ABK kasus latihan (perekam medis Unit RM) yang sudah final: usulan +2. */
function hdpFinalWorkload(SimWorkspace $ws): SimWorkloadAnalysis
{
    return asSimRole($ws, SimRole::HrOfficer, function () use ($ws) {
        $analysis = app(SaveWorkloadAnalysis::class)->handle(WorkloadCase::for($ws)->formData());

        return app(FinalizeWorkloadAnalysis::class)->handle($analysis);
    });
}

function hdpApproveJob(SimWorkspace $ws): void
{
    $job = asSimRole($ws, SimRole::HrOfficer, fn () => app(SubmitJobDescription::class)->handle(app(SaveJobDescription::class)->handle([
        'position' => 'Perekam Medis Pelaksana',
        'sim_service_unit_id' => simUnit('RM')->id,
        'purpose' => 'Mengelola rekam medis pasien agar lengkap, akurat, dan aman (simulasi).',
        'duties' => ['Menyediakan dan mengembalikan berkas rekam medis'],
        'responsibilities' => ['Kerahasiaan rekam medis'],
        'outputs' => ['Berkas rekam medis lengkap'],
        'competencies' => ['Klasifikasi dan kodefikasi penyakit'],
        'qualifications' => ['D3 Rekam Medis dan Informasi Kesehatan'],
        'effective_from' => '2027-02-01',
    ])));

    asSimRole($ws, SimRole::Executive, fn () => app(DecideJobDescription::class)->approve($job));
}

it('menu SDM memuat Rekrutmen, Orientasi, dan Pelatihan sesudah Dasbor Ketenagaan dan membatasi halaman per peran', function () {
    hdpAs($this->ws, SimRole::HrOfficer);
    $this->get(route('sim.hr.recruitment', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Dasbor Ketenagaan', 'Rekrutmen', 'Orientasi', 'Pelatihan'])
        ->assertSee(['Permintaan tenaga manual', 'Belum ada permintaan tenaga']);
    $this->get(route('sim.hr.orientations', $this->ws))->assertOk()->assertSee(['ORT-0001', 'Putri Anggraeni (fiktif)', '4/9']);
    $this->get(route('sim.hr.trainings', $this->ws))->assertOk()->assertSee(['PGW-016', 'PGW-029', 'BTCLS', 'Susun pelatihan']);
    $this->get(route('sim.hr.trainings', [$this->ws, 'tab' => 'kegiatan']))->assertOk()->assertSee(['PLT-H01', 'PLT-H02', 'Riwayat paket']);
    $this->get(route('sim.hr.trainings', [$this->ws, 'tab' => 'jam']))->assertOk()->assertSee(['Jam 12 bulan terakhir', 'Kurang 16 jam', 'Kurang 20 jam']);

    // Kepala Unit & Pimpinan membuka rekrutmen tanpa tombol susun; Pegawai membaca orientasi & pelatihan saja.
    hdpAs($this->ws, SimRole::UnitHead);
    $this->get(route('sim.hr.recruitment', $this->ws))->assertOk()->assertDontSee('Permintaan tenaga manual');
    $this->get(route('sim.hr.staff-request.create', $this->ws))->assertForbidden();
    hdpAs($this->ws, SimRole::Executive);
    $this->get(route('sim.hr.recruitment', $this->ws))->assertOk();
    $this->get(route('sim.hr.training.create', $this->ws))->assertForbidden();
    hdpAs($this->ws, SimRole::Employee);
    $this->get(route('sim.hr.recruitment', $this->ws))->assertForbidden();
    $this->get(route('sim.hr.orientations', $this->ws))->assertOk()->assertSee('ORT-0001');
    $this->get(route('sim.hr.trainings', $this->ws))->assertOk()->assertDontSee('Susun pelatihan');
    hdpAs($this->ws, SimRole::FinanceOfficer);
    $this->get(route('sim.hr.recruitment', $this->ws))->assertForbidden();
    $this->get(route('sim.hr.orientations', $this->ws))->assertForbidden();
    $this->get(route('sim.hr.trainings', $this->ws))->assertForbidden();
});

it('rekrutmen dari lembar ABK final: susun, ajukan, buka lowongan, seleksi, wawancara, hasil, lalu pegawai baru', function () {
    $analysis = hdpFinalWorkload($this->ws);

    // Lembar ABK final menautkan ke permintaan tenaga; daftar Rekrutmen menampilkan usulannya.
    hdpAs($this->ws, SimRole::HrOfficer);
    $this->get(route('sim.hr.workload', [$this->ws, $analysis->id]))->assertOk()->assertSee('Buat permintaan tenaga');
    $this->get(route('sim.hr.recruitment', $this->ws))->assertOk()->assertSee([$analysis->analysis_number, 'usulan', '+2 orang', 'Susun permintaan tenaga']);

    // Formulir terisi dari lembar ABK; tanpa uraian jabatan berlaku, draf tersimpan tetapi belum bisa diajukan.
    Livewire::withQueryParams(['abk' => $analysis->id])->test(StaffRequestShow::class, ['workspace' => $this->ws])
        ->assertSet('quantity', '2')
        ->assertSet('position', 'Perekam Medis Pelaksana')
        ->assertSet('educationLevel', 'd3')
        ->assertSee(['Belum ada yang berlaku', 'STR'])
        ->call('submit')
        ->assertDispatched('toast-show')
        ->assertRedirect();

    $request = inWorkspace($this->ws, fn () => SimStaffRequest::query()->sole());
    expect($request->status)->toBe(StaffRequestStatus::Draft)->and($request->quantity)->toBe(2);

    hdpApproveJob($this->ws);
    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id])
        ->assertSee('disetujui & berlaku')
        ->call('submit')
        ->assertHasNoErrors();
    expect($request->refresh()->status)->toBe(StaffRequestStatus::Submitted);

    // Pimpinan menyetujui: lowongan dibuka dan 6 lamaran fiktif masuk.
    hdpAs($this->ws, SimRole::Executive);
    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id])
        ->assertSee('Setujui &amp; buka lowongan', false)
        ->call('openDecision', 'approve-request')
        ->call('approve')
        ->assertHasNoErrors()
        ->assertSee(['PLM-0001', 'PLM-0006', 'Pencocokan syarat']);
    expect($request->refresh()->status)->toBe(StaffRequestStatus::Open);

    // Seleksi administrasi: menyatakan lolos padahal STR tidak ada ditolak tanpa alasan.
    hdpAs($this->ws, SimRole::HrOfficer);
    $page = Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id]);
    $page->call('openScreen', hdpApplicantId($this->ws, 'PLM-0003'))
        ->assertSee(['STR perekam medis', 'Belum ada'])
        ->set('screenDecision', 'passed')->call('screen')->assertDispatched('toast-show');
    expect(inWorkspace($this->ws, fn () => SimApplicant::query()->where('applicant_code', 'PLM-0003')->value('admin_status'))->value)->toBe('pending');

    foreach (['PLM-0001' => 'passed', 'PLM-0002' => 'passed', 'PLM-0003' => 'failed', 'PLM-0004' => 'passed', 'PLM-0005' => 'failed', 'PLM-0006' => 'passed'] as $code => $decision) {
        $page->call('openScreen', hdpApplicantId($this->ws, $code))->set('screenDecision', $decision)->set('screenNote', '')->call('screen')->assertHasNoErrors();
    }

    // Kepala Unit mengisi nilai wawancara (nilai rujukan lembar kasus).
    hdpAs($this->ws, SimRole::UnitHead);
    $page = Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id])->set('tab', 'wawancara')
        ->assertSee(['Nilai rujukan lembar kasus: 85.', 'Isi nilai'])
        ->assertDontSee('Citra Ayuningtyas');
    foreach (['PLM-0001' => 85, 'PLM-0002' => 78, 'PLM-0004' => 82, 'PLM-0006' => 70] as $code => $score) {
        $page->call('openInterview', hdpApplicantId($this->ws, $code))->set('interviewScore', (string) $score)->call('interview')->assertHasNoErrors();
    }

    // Pratinjau peringkat lalu ajukan hasil seleksi.
    hdpAs($this->ws, SimRole::HrOfficer);
    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id])->set('tab', 'hasil')
        ->assertSee('Pratinjau, belum dibekukan')
        ->assertSeeInOrder(['Anisa Rahmawati', 'Dani Kurniawan', 'Bima Aryasena'])
        ->call('openSubmitResult')
        ->set('startWorkOn', '2027-02-22')
        ->call('submitResult')
        ->assertHasNoErrors();
    expect($request->refresh()->status)->toBe(StaffRequestStatus::ResultSubmitted);

    $this->get(route('sim.hr.selection.print', [$this->ws, $request->id]))->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Berita Acara Hasil Seleksi', 'PLM-0003', 'tidak terpenuhi: STR perekam medis', 'Menunggu persetujuan']);

    // Pimpinan menyetujui hasil: dua pegawai baru + program orientasi.
    hdpAs($this->ws, SimRole::Executive);
    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id])
        ->call('openDecision', 'approve-result')
        ->call('approveResult')
        ->assertHasNoErrors()
        ->assertSee(['Pegawai PGW-030', 'Pegawai PGW-031', 'Orientasi ORT-0002']);

    expect($request->refresh()->status)->toBe(StaffRequestStatus::Completed)
        ->and(inWorkspace($this->ws, fn () => SimEmployee::query()->where('employee_number', 'PGW-030')->value('name')))->toBe('Anisa Rahmawati (fiktif)');

    $this->get(route('sim.hr.staff-request.print', [$this->ws, $request->id]))->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Permintaan Tenaga', $request->request_number, 'Lembar ABK '.$analysis->analysis_number]);
    $this->get(route('sim.hr.workload', [$this->ws, $analysis->id]))->assertOk()->assertSee('Permintaan tenaga '.$request->request_number);
    $this->get(route('sim.hr.orientations', $this->ws))->assertOk()->assertSee(['ORT-0002', 'ORT-0003', 'Anisa Rahmawati']);

    // Kunci jawaban: diterima PLM-0001 & PLM-0004; jebakan PLM-0003 & PLM-0005 tidak lolos administrasi.
    $rows = collect((new AnswerKey($this->ws->refresh()))->checks())->keyBy('key');
    expect($rows['u05a.recruitment']['status'])->toBe('match')
        ->and($rows['u05a.recruitment']['actual'])->toContain('PLM-0001 & PLM-0004')
        ->and($rows['trap.ineligible_applicant']['status'])->toBe('match');
});

it('permintaan tenaga manual wajib beralasan dan bisa dibatalkan atau ditolak dengan alasan', function () {
    hdpAs($this->ws, SimRole::HrOfficer);
    $rm = inWorkspace($this->ws, fn () => simUnit('RM')->id);

    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws])
        ->set('unit', (string) $rm)
        ->set('profession', 'Perekam medis')
        ->assertSet('position', 'Perekam Medis Pelaksana')
        ->assertSet('minExperience', '0')
        ->set('quantity', '1')
        ->call('save')
        ->assertDispatched('toast-show');
    expect(inWorkspace($this->ws, fn () => SimStaffRequest::query()->count()))->toBe(0);

    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws])
        ->set('unit', (string) $rm)->set('profession', 'Perekam medis')->set('quantity', '1')
        ->set('reason', 'Menggantikan perekam medis yang mengundurkan diri')
        ->call('save')
        ->assertRedirect();
    $request = inWorkspace($this->ws, fn () => SimStaffRequest::query()->sole());

    Livewire::test(StaffRequestShow::class, ['workspace' => $this->ws, 'staffRequest' => $request->id])
        ->call('openDecision', 'cancel-request')
        ->call('cancel')
        ->assertHasErrors(['decisionNote'])
        ->set('decisionNote', 'Kebutuhan sudah dipenuhi dari mutasi')
        ->call('cancel')
        ->assertHasNoErrors()
        ->assertSee(['Dibatalkan', 'Alasan pembatalan']);
    expect($request->refresh()->status)->toBe(StaffRequestStatus::Cancelled);
});

it('orientasi: Bagian SDM mencentang kegiatan umum, Kepala Unit menunjuk pendamping, mencentang kegiatan unit, dan menyatakan layak', function () {
    $orientation = inWorkspace($this->ws, fn () => SimOrientation::query()->with('items')->sole());
    $general = $orientation->items->where('category', OrientationItemCategory::General)->reject->isDone()->first();
    $unitItems = $orientation->items->where('category', OrientationItemCategory::Unit)->values();

    hdpAs($this->ws, SimRole::HrOfficer);
    Livewire::test(OrientationShow::class, ['workspace' => $this->ws, 'orientation' => $orientation->id])
        ->assertSee(['Anda bertugas sebagai Bagian SDM', $general->title])
        ->assertDontSee('Tunjuk pendamping')
        ->call('toggle', $general->id)
        ->call('toggle', $unitItems[0]->id)
        ->assertDispatched('toast-show');
    expect(inWorkspace($this->ws, fn () => $orientation->items()->whereNotNull('done_at')->count()))->toBe(5);

    hdpAs($this->ws, SimRole::UnitHead);
    $mentor = inWorkspace($this->ws, fn () => SimEmployee::query()->where('employee_number', 'PGW-016')->value('id'));
    $page = Livewire::test(OrientationShow::class, ['workspace' => $this->ws, 'orientation' => $orientation->id])
        ->assertSee(['Tunjuk pendamping', 'PGW-016'])
        ->call('toggle', $unitItems[0]->id)
        ->assertDispatched('toast-show')
        ->set('mentor', (string) $mentor)
        ->call('assignMentor')
        ->assertHasNoErrors();

    foreach ($unitItems as $item) {
        $page->call('toggle', $item->id);
    }

    $page->call('openEvaluation', 'complete-orientation')
        ->set('evaluationNote', 'Mampu bekerja mandiri di IGD (simulasi)')
        ->call('complete')
        ->assertHasNoErrors()
        ->assertSee('Selesai, layak bekerja mandiri');

    expect($orientation->refresh()->status)->toBe(OrientationStatus::Completed);
    $this->get(route('sim.hr.orientation.print', [$this->ws, $orientation->id]))->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Lembar Orientasi Pegawai Baru', 'ORT-0001', 'Layak bekerja mandiri', 'Mampu bekerja mandiri di IGD']);
    expect(collect((new AnswerKey($this->ws->refresh()))->checks())->firstWhere('key', 'u05a.orientation')['status'])->toBe('match');
});

it('pelatihan dari kebutuhan BTCLS: susun, ajukan, setujui, catat hasil, sertifikat masuk register dokumen', function () {
    hdpAs($this->ws, SimRole::HrOfficer);
    Livewire::test(TrainingIndex::class, ['workspace' => $this->ws])
        ->assertSee(['BTCLS (2 pegawai)', 'Belum direncanakan']);

    Livewire::withQueryParams(['kompetensi' => 'BTCLS'])->test(TrainingShow::class, ['workspace' => $this->ws])
        ->assertSet('title', 'Pelatihan BTCLS (simulasi)')
        ->assertSet('certificateName', 'Sertifikat BTCLS')
        ->assertCount('participants', 2)
        ->assertSee(['P-1 Kompetensi wajib jadwal: BTCLS', 'Tambah dari daftar kebutuhan (2 cocok)'])
        ->set('hours', '16')
        ->set('certificateYears', '2')
        ->call('submit')
        ->assertRedirect();

    $training = inWorkspace($this->ws, fn () => SimTraining::query()->where('is_history', false)->sole());
    expect($training->status)->toBe(TrainingStatus::Submitted)->and($training->training_number)->toBe('PLT-0001');

    hdpAs($this->ws, SimRole::Executive);
    Livewire::test(TrainingShow::class, ['workspace' => $this->ws, 'training' => $training->id])
        ->call('openDecision', 'approve-training')
        ->call('approve')
        ->assertHasNoErrors();

    hdpAs($this->ws, SimRole::HrOfficer);
    $participants = inWorkspace($this->ws, fn () => $training->participants()->pluck('id'));
    $page = Livewire::test(TrainingShow::class, ['workspace' => $this->ws, 'training' => $training->id])
        ->assertSee('Simpan hasil &amp; selesaikan', false);
    foreach ($participants as $id) {
        $page->set("results.{$id}.result", 'passed');
    }
    $page->call('saveResults')->assertHasNoErrors()->assertSee(['PLT-0001/01', 'PLT-0001/02', 'terverifikasi', 'Cetak sertifikat']);

    expect($training->refresh()->status)->toBe(TrainingStatus::Completed)
        ->and(inWorkspace($this->ws, fn () => SimEmployeeDocument::query()->where('number', 'like', 'PLT-0001/%')->count()))->toBe(2);

    // Kebutuhan BTCLS terpenuhi; register dokumen menandai asal sertifikat; cetakan memuat label simulasi.
    $this->get(route('sim.hr.trainings', $this->ws))->assertOk()->assertSee('Tidak ada kebutuhan pelatihan');
    $this->get(route('sim.hr.documents', [$this->ws, 'cari' => 'PLT-0001']))->assertOk()->assertSee('Dari pelatihan PLT-0001');
    $this->get(route('sim.hr.training.print', [$this->ws, $training->id]))->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Daftar Peserta &amp; Hasil Pelatihan', 'Lulus', 'PLT-0001/01'], false);
    $this->get(route('sim.hr.training.certificates', [$this->ws, $training->id]))->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'SIMULASI', 'Putri Anggraeni (fiktif)', 'Sertifikat BTCLS berlaku sampai']);
    $this->get(route('sim.hr.training-needs.print', $this->ws))->assertOk()->assertSee(['Kebutuhan &amp; Jam Pelatihan', 'Tidak ada kebutuhan pelatihan.'], false);

    $row = collect((new AnswerKey($this->ws->refresh()))->checks())->firstWhere('key', 'u05a.training');
    expect($row['status'])->toBe('match')->and($row['actual'])->toContain('PGW-016 & PGW-029');
});

it('peserta di luar daftar kebutuhan wajib beralasan, hasil baru dicatat setelah pelatihan selesai', function () {
    hdpAs($this->ws, SimRole::HrOfficer);
    $other = inWorkspace($this->ws, fn () => SimEmployee::query()->where('employee_number', 'PGW-001')->value('id'));

    $page = Livewire::test(TrainingShow::class, ['workspace' => $this->ws])
        ->set('title', 'Komunikasi Efektif Lanjutan (simulasi)')
        ->set('hours', '4')
        ->set('startsOn', '2027-03-01')->set('endsOn', '2027-03-01')
        ->set('newParticipant', (string) $other)->call('addParticipant')
        ->assertSee(['Di luar daftar kebutuhan', 'alasan wajib'])
        ->call('save')
        ->assertDispatched('toast-show');
    expect(inWorkspace($this->ws, fn () => SimTraining::query()->where('is_history', false)->count()))->toBe(0);

    $page->set('participants.0.note', 'Pengembangan komunikasi dengan pasien')->call('submit')->assertRedirect();
    $training = inWorkspace($this->ws, fn () => SimTraining::query()->where('is_history', false)->sole());

    hdpAs($this->ws, SimRole::Executive);
    Livewire::test(TrainingShow::class, ['workspace' => $this->ws, 'training' => $training->id])->call('openDecision', 'approve-training')->call('approve');

    hdpAs($this->ws, SimRole::HrOfficer);
    Livewire::test(TrainingShow::class, ['workspace' => $this->ws, 'training' => $training->id])
        ->assertSee('Hasil per peserta dicatat setelah pelatihan selesai')
        ->assertDontSee('Simpan hasil');
});
