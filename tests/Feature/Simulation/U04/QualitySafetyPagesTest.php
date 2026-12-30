<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\InvestigationKind;
use App\Enums\QualityActionStatus;
use App\Enums\RcaStatus;
use App\Enums\ScenarioMode;
use App\Enums\SimRole;
use App\Livewire\Simulation\Quality\ActionIndex;
use App\Livewire\Simulation\Quality\IncidentIndex;
use App\Livewire\Simulation\Quality\IncidentShow;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\SimWorkspace;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;

/*
 * U-04 tampilan keselamatan pasien & perbaikan (langkah 27-5a): Insiden Keselamatan Pasien (lapor dari kasus
 * latihan, telaah + grading, RCA, selesai) dan Tindak Lanjut Perbaikan (bukti → verifikasi). Tanggal uji 15 Feb 2027.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);
    $session = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 1, groupSize: 1,
        roles: [SimRole::QualityTeam, SimRole::UnitHead, SimRole::Auditor, SimRole::Executive, SimRole::FrontDesk, SimRole::IncidentReporter]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session->refresh(), $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;
    $this->actingAs($this->student);
});

function qspAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function qspIncident(SimWorkspace $ws, string $number): SimIncident
{
    return inWorkspace($ws, fn () => SimIncident::query()->where('incident_number', $number)->firstOrFail());
}

function qspAction(SimWorkspace $ws, string $number): SimQualityAction
{
    return inWorkspace($ws, fn () => SimQualityAction::query()->where('action_number', $number)->firstOrFail());
}

function qspEmployee(SimWorkspace $ws, string $number): int
{
    return inWorkspace($ws, fn () => SimEmployee::query()->where('employee_number', $number)->value('id'));
}

test('menu Insiden dan Tindak Lanjut tampil untuk Tim Mutu dengan isi paket', function () {
    qspAs($this->ws, SimRole::QualityTeam);

    $this->get(route('sim.quality.incidents', $this->ws))->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Mutu (U-04)', 'Dashboard Mutu', 'Indikator Mutu', 'Tindak Lanjut Perbaikan', 'Insiden Keselamatan Pasien'])
        ->assertSee(['Kasus latihan KASUS-U04-01', 'Laporkan kasus ini', 'Matriks grading', 'INS-0001', 'INS-0003', 'Lewat 2 × 24 jam']);

    $this->get(route('sim.quality.actions', $this->ws))->assertOk()
        ->assertSee(['TLP-0002', 'TLP-0004', 'TLP-0006', 'Lewat tenggat', 'Nilai efektivitas', 'Tindakan manual'])
        ->assertDontSee('TLP-0001'); // bawaan: hanya yang belum ditutup

    $this->get(route('sim.quality.actions', [$this->ws, 'status' => 'closed']))->assertOk()->assertSee(['TLP-0001', 'TLP-0003', 'TLP-0005']);
    $this->get(route('sim.quality.incidents.print', $this->ws))->assertOk()->assertSee(['Register Insiden Keselamatan Pasien', 'KASUS-R01', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA']);
    $this->get(route('sim.quality.actions.print', [$this->ws, 'status' => 'aktif']))->assertOk()->assertSee(['Daftar Tindak Lanjut Perbaikan', 'TLP-0004']);
});

test('peran biasa melapor dari kasus latihan, hanya melihat laporannya sendiri, Tim Mutu menelaah sampai RCA final dan selesai', function () {
    qspAs($this->ws, SimRole::FrontDesk);
    $this->get(route('sim.quality.incidents', $this->ws))->assertOk()->assertSee('Laporan saya')->assertDontSee('INS-0001');
    $this->get(route('sim.quality.dashboard', $this->ws))->assertForbidden();
    $this->get(route('sim.quality.incident', [$this->ws, qspIncident($this->ws, 'INS-0001')->id]))->assertForbidden();

    Livewire::test(IncidentIndex::class, ['workspace' => $this->ws])
        ->call('openReport', true)
        ->assertSet('report.case_code', 'KASUS-U04-01')
        ->set('report.incident_type', 'knc')
        ->set('report.occurred_at', '2027-02-15T08:15')
        ->set('report.chronology', 'Berkas dua pasien bernama mirip tertukar, diketahui saat cek identitas di poli.')
        ->set('report.immediate_action', 'Berkas ditukar kembali sebelum pemeriksaan.')
        ->call('submitReport')
        ->assertHasNoErrors();

    $incident = qspIncident($this->ws, 'INS-0004');
    expect($incident->status)->toBe(IncidentStatus::Reported)->and($incident->case_code)->toBe('KASUS-U04-01');
    $this->get(route('sim.quality.incident', [$this->ws, $incident->id]))->assertOk()->assertSee(['Menunggu telaah awal oleh Tim Mutu', 'Laporan pelapor']);

    qspAs($this->ws, SimRole::QualityTeam);
    $page = Livewire::test(IncidentShow::class, ['workspace' => $this->ws, 'incident' => $incident->id])
        ->set('rImpact', '3')->set('rProbability', '4')
        ->assertSee('Grading Kuning')
        ->set('rInvestigation', 'rca')
        ->set('rNote', 'Nyaris cedera; kejadian serupa pernah terjadi, maka probabilitas sering.')
        ->call('submitReview');

    $incident->refresh();
    expect($incident->grade)->toBe(IncidentGrade::Yellow)->and($incident->investigation)->toBe(InvestigationKind::Rca);
    $rca = inWorkspace($this->ws, fn () => $incident->rca()->firstOrFail());

    $page->set('rcaTeam', 'Tim Mutu, Kepala Unit Rekam Medis, perawat poli')
        ->set('rcaTimeline', [['time' => '2027-02-15T08:10', 'event' => 'Berkas diantar ke poli'], ['time' => '2027-02-15T08:15', 'event' => 'Perawat menemukan berkas tertukar']])
        ->set('rcaCauses', [['category' => 'task', 'description' => 'Label sampul hanya memuat nama', 'evidence' => 'Observasi 10 berkas']])
        ->set('rcaWhys', ['Berkas tertukar', 'Nama pasien mirip', 'Label tidak memuat tanggal lahir'])
        ->set('rcaRoot', 'Label sampul berkas tidak memuat dua penanda identitas.')
        ->set('rcaRecommendation', 'Label berkas memuat nama, No. RM, dan tanggal lahir.')
        ->call('finalizeRca');
    expect($rca->refresh()->status)->toBe(RcaStatus::Draft); // belum ada tindakan RCA

    $page->call('actionForRca')
        ->assertSet('aTitle', 'Label berkas memuat nama, No. RM, dan tanggal lahir.')
        ->set('aPic', (string) qspEmployee($this->ws, 'PGW-008'))
        ->call('saveAction')
        ->call('finalizeRca');
    expect($rca->refresh()->status)->toBe(RcaStatus::Final);

    $page->call('openClose')->call('closeIncident');
    expect($incident->refresh()->status)->toBe(IncidentStatus::Closed);

    $this->get(route('sim.quality.incident.print', [$this->ws, $incident->id]))->assertOk()
        ->assertSee(['Laporan Insiden INS-0004', $rca->rca_number, 'Label sampul berkas tidak memuat dua penanda identitas.', 'TLP-0007']);
});

test('Kepala Unit mencatat bukti, Tim Mutu menilai belum efektif lalu efektif; tindakan temuan audit dinilai Auditor', function () {
    $tlp2 = qspAction($this->ws, 'TLP-0002');

    qspAs($this->ws, SimRole::UnitHead);
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])
        ->call('openEvidence', $tlp2->id)
        ->set('evidence', 'Briefing identifikasi pasien dilakukan di IGD tiap pergantian shift.')
        ->call('saveEvidence');
    expect($tlp2->refresh()->status)->toBe(QualityActionStatus::AwaitingVerification);

    qspAs($this->ws, SimRole::QualityTeam);
    $page = Livewire::test(ActionIndex::class, ['workspace' => $this->ws])
        ->call('openVerify', $tlp2->id)->set('verdict', '0')->set('verifyNote', 'Observasi: dua dari lima petugas belum mengikuti briefing.')->set('newDue', '2027-03-01')
        ->call('saveVerify');
    expect($tlp2->refresh()->status)->toBe(QualityActionStatus::Open)->and($tlp2->due_on->toDateString())->toBe('2027-03-01');

    $tlp4 = qspAction($this->ws, 'TLP-0004');
    qspAs($this->ws, SimRole::UnitHead);
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openEvidence', $tlp4->id)->set('evidence', 'Formulir persetujuan tindakan dilengkapi di Poli Umum.')->call('saveEvidence');

    qspAs($this->ws, SimRole::QualityTeam);
    $this->get(route('sim.quality.actions', $this->ws))->assertOk(); // Tim Mutu tidak menilai tindakan temuan audit
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openVerify', $tlp4->id)->set('verifyNote', 'Sudah dicek.')->call('saveVerify');
    expect($tlp4->refresh()->status)->toBe(QualityActionStatus::AwaitingVerification);

    qspAs($this->ws, SimRole::Auditor);
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openVerify', $tlp4->id)->set('verifyNote', 'Audit ulang 10 berkas: semua lengkap.')->call('saveVerify');
    expect($tlp4->refresh()->status)->toBe(QualityActionStatus::Closed);

    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openHistory', $tlp4->id)->assertSee(['Bukti dicatat', 'Ditutup efektif']);
});

test('Pelapor hanya melihat register tanpa detail laporan orang lain; dosen membaca semua; ruang Puskesmas tidak punya menu', function () {
    qspAs($this->ws, SimRole::IncidentReporter);
    $this->get(route('sim.quality.incidents', $this->ws))->assertOk()->assertSee(['INS-0001', 'Detail terbatas'])->assertDontSee('Kasus latihan KASUS-R01');
    $this->get(route('sim.quality.incident', [$this->ws, qspIncident($this->ws, 'INS-0002')->id]))->assertForbidden();
    $this->get(route('sim.quality.actions', $this->ws))->assertForbidden();

    qspAs($this->ws, SimRole::Executive);
    $this->get(route('sim.quality.incident', [$this->ws, qspIncident($this->ws, 'INS-0002')->id]))->assertOk()->assertSee('Investigasi sederhana')->assertDontSee(['Simpan telaah', 'Simpan hasil']);

    $this->actingAs($this->lecturer);
    $this->get(route('sim.quality.incident', [$this->ws, qspIncident($this->ws, 'INS-0003')->id]))->assertOk()->assertSee('Menunggu telaah awal')->assertDontSee('Simpan telaah');
    $this->get(route('sim.quality.actions', $this->ws))->assertOk()->assertDontSee('Catat bukti');
});
