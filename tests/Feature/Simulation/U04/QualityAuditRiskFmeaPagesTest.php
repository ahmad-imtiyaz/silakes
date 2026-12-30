<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\AuditStatus;
use App\Enums\FmeaStatus;
use App\Enums\QualityActionStatus;
use App\Enums\ResidualStatus;
use App\Enums\RiskLevel;
use App\Enums\ScenarioMode;
use App\Enums\SimRole;
use App\Livewire\Simulation\Quality\ActionIndex;
use App\Livewire\Simulation\Quality\AuditIndex;
use App\Livewire\Simulation\Quality\AuditShow;
use App\Livewire\Simulation\Quality\FmeaIndex;
use App\Livewire\Simulation\Quality\FmeaShow;
use App\Livewire\Simulation\Quality\RiskIndex;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityUnit;
use App\Models\Simulation\SimRisk;
use App\Models\SimWorkspace;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;

/*
 * U-04 tampilan Audit Mutu Internal, Register Risiko, FMEA (langkah 27-5b). Tanggal uji 15 Feb 2027.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);
    $session = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 1, groupSize: 1,
        roles: [SimRole::QualityTeam, SimRole::UnitHead, SimRole::Auditor, SimRole::Executive, SimRole::FrontDesk]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session->refresh(), $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->lecturer = $lecturer;
    $this->actingAs($this->ws->members()->firstOrFail());
});

function qarAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function qarEmployee(SimWorkspace $ws, string $number): string
{
    return (string) inWorkspace($ws, fn () => SimEmployee::query()->where('employee_number', $number)->value('id'));
}

function qarUnit(SimWorkspace $ws, string $name): string
{
    return (string) inWorkspace($ws, fn () => SimQualityUnit::query()->where('name', $name)->value('id'));
}

test('ketiga menu tampil dengan isi paket: AUD-0001 85%, peta risiko, kasus FMEA', function () {
    qarAs($this->ws, SimRole::QualityTeam);
    $audit = inWorkspace($this->ws, fn () => SimAudit::query()->where('audit_number', 'AUD-0001')->firstOrFail());

    $this->get(route('sim.quality.audits', $this->ws))->assertOk()
        ->assertSeeInOrder(['Insiden Keselamatan Pasien', 'Audit Mutu Internal', 'Register Risiko', 'FMEA'])
        ->assertSee(['AUD-0001', '85%', '20/20 isian', '2 temuan'])->assertDontSee('Rencanakan audit');
    $this->get(route('sim.quality.audit', [$this->ws, $audit->id]))->assertOk()
        ->assertSee(['Daftar periksa', 'TMU-0001', 'TMU-0002', 'TLP-0003', 'Kolom ringkasan pemeriksaan kosong.'])->assertDontSee('Catat temuan');
    $this->get(route('sim.quality.audit.print', [$this->ws, $audit->id]))->assertOk()->assertSee(['Laporan Audit Mutu Internal AUD-0001', '85%', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA']);

    $this->get(route('sim.quality.risks', $this->ws))->assertOk()->assertSee(['Peta risiko awal', 'RSK-0002', '4×4 = 16', 'Sangat tinggi', 'Tindakan mitigasi', 'Ubah / nilai residual']);
    $this->get(route('sim.quality.risks.print', $this->ws))->assertOk()->assertSee(['Register Risiko', 'RSK-0005', 'Dinilai']);

    $this->get(route('sim.quality.fmeas', $this->ws))->assertOk()->assertSee(['Kasus latihan FMEA', 'Alur pelabelan berkas rekam medis', 'Susun dari kasus latihan', 'Belum ada lembar FMEA']);
});

test('Auditor merencanakan audit, mengisi daftar periksa, mencatat temuan, melaporkan, lalu menutup setelah tindakan efektif', function () {
    qarAs($this->ws, SimRole::Auditor);
    Livewire::test(AuditIndex::class, ['workspace' => $this->ws])
        ->call('openPlan')
        ->set('plan.title', 'Audit identifikasi pasien di loket')
        ->set('plan.unit_id', qarUnit($this->ws, 'Pendaftaran dan Admisi'))
        ->set('plan.scope', 'Kepatuhan cek dua identitas saat pendaftaran pasien lama.')
        ->set('plan.criteria', "Petugas menanyakan nama lengkap\nPetugas mencocokkan tanggal lahir")
        ->set('plan.samples', "Pendaftaran 1\nPendaftaran 2")
        ->call('savePlan')->assertHasNoErrors();

    $audit = inWorkspace($this->ws, fn () => SimAudit::query()->with(['criteria', 'samples'])->where('audit_number', 'AUD-0002')->firstOrFail());
    [$c1, $c2] = $audit->criteria->all();
    [$s1, $s2] = $audit->samples->all();

    $page = Livewire::test(AuditShow::class, ['workspace' => $this->ws, 'audit' => $audit->id]);
    foreach ([[$c1, $s1], [$c1, $s2], [$c2, $s1]] as [$c, $s]) {
        $page->call('openCell', $c->id, $s->id)->call('saveCell');
    }
    $page->call('openCell', $c2->id, $s2->id)->set('cellResult', 'nonconforming')->call('saveCell');
    expect(inWorkspace($this->ws, fn () => $audit->results()->count()))->toBe(3); // bukti wajib
    $page->set('cellEvidence', 'Tanggal lahir tidak ditanyakan.')->call('saveCell');

    expect($audit->refresh()->status)->toBe(AuditStatus::InProgress);
    $page->assertSee('75%')
        ->call('openFinding', $c2->id)->set('finding.description', 'Tanggal lahir tidak dicocokkan pada 1 dari 2 pendaftaran.')->set('finding.recommendation', 'Tambahkan tanggal lahir ke langkah wajib pencarian.')->call('saveFinding')
        ->call('openReport')->set('conclusion', 'Kepatuhan 3 dari 4 butir (75%).')->call('report');
    expect($audit->refresh()->status)->toBe(AuditStatus::Reported);

    $finding = inWorkspace($this->ws, fn () => $audit->findings()->firstOrFail());
    $page->call('actionForFinding', $finding->id)->set('aPic', qarEmployee($this->ws, 'PGW-007'))->call('saveAction')
        ->call('close');
    expect($audit->refresh()->status)->toBe(AuditStatus::Reported); // tindakan belum efektif

    $action = inWorkspace($this->ws, fn () => SimQualityAction::query()->where('source_type', 'finding')->where('source_id', $finding->id)->firstOrFail());
    qarAs($this->ws, SimRole::UnitHead);
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openEvidence', $action->id)->set('evidence', 'Langkah pencarian pasien direvisi di SOP.')->call('saveEvidence');
    qarAs($this->ws, SimRole::Auditor);
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openVerify', $action->id)->set('verifyNote', 'Observasi ulang 5 pendaftaran: semua sesuai.')->call('saveVerify');
    expect($action->refresh()->status)->toBe(QualityActionStatus::Closed);

    Livewire::test(AuditShow::class, ['workspace' => $this->ws, 'audit' => $audit->id])->call('close');
    expect($audit->refresh()->status)->toBe(AuditStatus::Closed);
});

test('Kepala Unit menambah risiko, Tim Mutu membuat mitigasi; residual jadi Dinilai setelah mitigasi efektif', function () {
    qarAs($this->ws, SimRole::UnitHead);
    $form = ['unit_id' => qarUnit($this->ws, 'Farmasi'), 'process' => 'Penyerahan obat', 'risk' => 'Obat diserahkan ke pasien yang salah', 'cause' => 'Nama pasien dipanggil tanpa cek tanggal lahir', 'impact_text' => 'Pasien menerima obat orang lain', 'existing_controls' => '', 'likelihood' => '3', 'impact' => '5', 'owner_id' => qarEmployee($this->ws, 'PGW-025'), 'residual_likelihood' => '', 'residual_impact' => '', 'residual_note' => ''];
    Livewire::test(RiskIndex::class, ['workspace' => $this->ws])->call('create')->set('form', $form)->call('save')->assertHasNoErrors()
        ->assertDontSee('Tindakan mitigasi'); // Kepala Unit tidak membuat tindakan

    $risk = inWorkspace($this->ws, fn () => SimRisk::query()->where('risk_number', 'RSK-0006')->firstOrFail());
    expect($risk->score)->toBe(15)->and($risk->level)->toBe(RiskLevel::VeryHigh);

    qarAs($this->ws, SimRole::QualityTeam);
    Livewire::test(RiskIndex::class, ['workspace' => $this->ws])->call('actionForRisk', $risk->id)->set('aTitle', 'Cek nama + tanggal lahir saat penyerahan obat')->set('aPic', qarEmployee($this->ws, 'PGW-025'))->call('saveAction');
    $action = inWorkspace($this->ws, fn () => SimQualityAction::query()->where('source_type', 'risk')->where('source_id', $risk->id)->firstOrFail());
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openEvidence', $action->id)->set('evidence', 'SOP penyerahan obat direvisi.')->call('saveEvidence')
        ->call('openVerify', $action->id)->set('verifyNote', 'Observasi 10 penyerahan sesuai.')->call('saveVerify');

    qarAs($this->ws, SimRole::UnitHead);
    Livewire::test(RiskIndex::class, ['workspace' => $this->ws])->call('edit', $risk->id)->set('form.residual_likelihood', '1')->set('form.residual_impact', '5')->call('save');
    expect($risk->refresh()->residual_score)->toBe(5)->and($risk->residual_status)->toBe(ResidualStatus::Assessed);
});

test('Tim Mutu menyusun FMEA dari kasus latihan; prioritas wajib bermitigasi sebelum final, lalu skor ulang', function () {
    qarAs($this->ws, SimRole::QualityTeam);
    Livewire::test(FmeaIndex::class, ['workspace' => $this->ws])->call('openSheet', true)
        ->assertSet('sheet.process', 'Alur pelabelan berkas rekam medis')
        ->call('saveSheet')->assertHasNoErrors();

    $sheet = inWorkspace($this->ws, fn () => SimFmeaSheet::query()->firstOrFail());
    expect($sheet->case_key)->toBe('labeling')->and($sheet->change_effective_on->toDateString())->toBe('2027-03-01');

    $page = Livewire::test(FmeaShow::class, ['workspace' => $this->ws, 'fmea' => $sheet->id])
        ->call('addMode', 1)
        ->set('mode.failure_mode', 'Label dicetak untuk pasien yang salah')
        ->set('mode.effect', 'Berkas tertukar antarpasien')
        ->set('mode.cause', 'Antrean cetak label tidak diberi nama pasien')
        ->set('mode.severity', '7')->set('mode.occurrence', '5')->set('mode.detection', '4')
        ->call('saveMode')
        ->call('addMode', 0)
        ->set('mode.failure_mode', 'Nomor RM salah ketik')->set('mode.effect', 'Label tidak cocok')->set('mode.cause', 'Ketik manual')
        ->set('mode.severity', '3')->set('mode.occurrence', '3')->set('mode.detection', '3')
        ->call('saveMode')
        ->assertSee(['140', 'Prioritas'])
        ->call('finalize');
    expect($sheet->refresh()->status)->toBe(FmeaStatus::Draft);

    $priority = inWorkspace($this->ws, fn () => $sheet->modes()->where('rpn', 140)->firstOrFail());
    $page->call('actionForMode', $priority->id)->set('aTitle', 'Label dicetak dari layar pasien yang sedang dibuka')->set('aUnit', qarUnit($this->ws, 'Rekam Medis dan Informasi Kesehatan'))->set('aPic', qarEmployee($this->ws, 'PGW-008'))->call('saveAction')
        ->call('finalize');
    expect($sheet->refresh()->status)->toBe(FmeaStatus::Final);

    $action = inWorkspace($this->ws, fn () => SimQualityAction::query()->where('source_type', 'fmea_mode')->firstOrFail());
    Livewire::test(ActionIndex::class, ['workspace' => $this->ws])->call('openEvidence', $action->id)->set('evidence', 'Fitur cetak label dari layar pasien diterapkan.')->call('saveEvidence')
        ->call('openVerify', $action->id)->set('verifyNote', 'Uji 20 label tanpa tertukar.')->call('saveVerify');

    Livewire::test(FmeaShow::class, ['workspace' => $this->ws, 'fmea' => $sheet->id])->assertSee('Skor ulang')
        ->call('openRescore', $priority->id)->set('rescore.occurrence', '2')->set('rescore.detection', '2')->call('saveRescore');
    expect($priority->refresh()->after_rpn)->toBe(28);

    $this->get(route('sim.quality.fmea.print', [$this->ws, $sheet->id]))->assertOk()->assertSee(['Lembar FMEA', '140 *', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA']);
});

test('peran tanpa akses ditolak; dosen membaca tanpa tombol', function () {
    qarAs($this->ws, SimRole::FrontDesk);
    $this->get(route('sim.quality.audits', $this->ws))->assertForbidden();
    $this->get(route('sim.quality.risks', $this->ws))->assertForbidden();
    $this->get(route('sim.quality.fmeas', $this->ws))->assertForbidden();

    $this->actingAs($this->lecturer);
    $this->get(route('sim.quality.risks', $this->ws))->assertOk()->assertSee('RSK-0001')->assertDontSee(['Tambah risiko', 'Tindakan mitigasi']);
    $this->get(route('sim.quality.fmeas', $this->ws))->assertOk()->assertDontSee('Susun dari kasus latihan');
});
