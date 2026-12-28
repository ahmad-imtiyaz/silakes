<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\ActivityPlanStatus;
use App\Enums\FollowUpStatus;
use App\Enums\ProgramEvaluationStatus;
use App\Enums\ReportStatus;
use App\Enums\ScenarioMode;
use App\Enums\SimRole;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Puskesmas\ActivityIndex;
use App\Livewire\Simulation\Puskesmas\ActivityShow;
use App\Livewire\Simulation\Puskesmas\EvaluationIndex;
use App\Livewire\Simulation\Puskesmas\EvaluationShow;
use App\Livewire\Simulation\Puskesmas\PlanIndex;
use App\Livewire\Simulation\Puskesmas\PlanShow;
use App\Livewire\Simulation\Puskesmas\ReportIndex;
use App\Livewire\Simulation\Puskesmas\ReportShow;
use App\Livewire\Simulation\Reports\Recap;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimReport;
use App\Models\Simulation\SimTargetEstimate;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\CoverageCalculator;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/*
 * U-06 Puskesmas, tampilan lanjutan (langkah 18-5): Perencanaan Kegiatan (RUK/RPK + kalender), detail
 * kegiatan & peserta + penelusuran, Pelaporan & Profil Puskesmas, Evaluasi & Tindak Lanjut, dan integrasi
 * laporan cakupan program di U-03. Tanggal uji: Senin 15 Feb 2027 (bulan lalu = Januari 2027).
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $session = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 1, groupSize: 1,
        roles: [SimRole::PuskesmasOfficer, SimRole::ProgramPic, SimRole::DataManager, SimRole::PuskesmasHead, SimRole::Cashier]);
    $session->scenario->update(['sim_dataset_id' => puskesmasDataset()->id, 'facility_type' => 'puskesmas']);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session->refresh(), $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->pkm = $session->workspaces()->firstOrFail();
    $this->student = $this->pkm->members()->firstOrFail();
    $this->lecturer = $lecturer;
});

function pkm5As(SimWorkspace $workspace, SimRole $role): void
{
    session(['sim_role.'.$workspace->id => $role->value]);
}

function pkm5Region(SimWorkspace $workspace, string $code): int
{
    return inWorkspace($workspace, fn () => (int) SimRegion::query()->where('code', $code)->value('id'));
}

function pkm5Plan(SimWorkspace $workspace, string $number): SimActivityPlan
{
    return inWorkspace($workspace, fn () => SimActivityPlan::query()->where('plan_number', $number)->firstOrFail());
}

test('halaman lanjutan U-06 tampil dengan isi paket dan menu urut tabel dokumen', function () {
    pkm5As($this->pkm, SimRole::DataManager);
    $this->actingAs($this->student);

    $this->get(route('sim.puskesmas.plans', $this->pkm))->assertOk()
        ->assertSeeInOrder(['Profil Fasilitas &amp; Wilayah', 'Pendaftaran &amp; Pelayanan Dasar', 'Profil Program &amp; Indikator', 'Perencanaan Kegiatan', 'Pencatatan Kegiatan &amp; Sasaran', 'Pelaporan &amp; Profil Puskesmas', 'Evaluasi &amp; Tindak Lanjut'], false)
        ->assertSee('RUK-0001')->assertSee('RPK-0001')->assertSee('Disetujui')->assertDontSee('Susun RUK baru')
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
    $this->get(route('sim.puskesmas.plans', [$this->pkm, 'tab' => 'kalender', 'bulan' => '2027-01']))->assertOk()->assertSee('Terlaksana')->assertSee('KGT-0001');
    $this->get(route('sim.puskesmas.plans', [$this->pkm, 'tab' => 'kalender', 'bulan' => '2027-02']))->assertOk()->assertSee('Belum jatuh tempo')->assertSee('RPK-0001');

    $rpk = pkm5Plan($this->pkm, 'RPK-0001');
    $this->get(route('sim.puskesmas.plan', [$this->pkm, $rpk->id]))->assertOk()->assertSee('Realisasi')->assertSee('KGT-0001')->assertSee('RUK-0001')->assertDontSee('Tambah baris');

    $activity = inWorkspace($this->pkm, fn () => SimProgramActivity::query()->where('activity_number', 'KGT-0001')->firstOrFail());
    $this->get(route('sim.puskesmas.activity', [$this->pkm, $activity->id]))->assertOk()
        ->assertSee('Telusuri rencana sampai laporan')->assertSee('RUK-0001')->assertSee('RPK-0001')->assertSee('Belum ada laporan bulanan final')->assertSee('SAS-0001');

    $this->get(route('sim.puskesmas.reports', [$this->pkm, 'bulan' => '2027-01']))->assertOk()
        ->assertSee('Desa A')->assertSee('Desa B')->assertSee('V-3')->assertSee('Simpan sebagai draf laporan')->assertSee('Belum ada laporan bulanan');
    $this->get(route('sim.puskesmas.reports', [$this->pkm, 'tab' => 'profil', 'bulan' => '2027-01']))->assertOk()
        ->assertSee('Wilayah kerja')->assertSee('Capaian program')->assertSee('Posyandu');
    $this->get(route('sim.puskesmas.evaluations', $this->pkm))->assertOk()->assertSee('Belum ada lembar evaluasi')->assertDontSee('Susun lembar evaluasi');
});

test('RUK disusun dan diajukan lewat layar, dikembalikan dan disetujui Kepala Puskesmas, lalu RPK disusun dan diberi tanggal', function () {
    pkm5As($this->pkm, SimRole::ProgramPic);
    $regionA = pkm5Region($this->pkm, 'DS-A');

    Livewire::actingAs($this->student)->test(PlanIndex::class, ['workspace' => $this->pkm])
        ->assertSee('Susun RUK baru')
        ->call('openCreate')
        ->set('newYear', '2028')->set('newNotes', 'Dasar: capaian 2027.')
        ->call('create');
    $ruk = inWorkspace($this->pkm, fn () => SimActivityPlan::query()->where('year', 2028)->sole());
    expect($ruk->plan_number)->toBe('RUK-0002')->and($ruk->status)->toBe(ActivityPlanStatus::Draft);

    Livewire::actingAs($this->student)->test(PlanShow::class, ['workspace' => $this->pkm, 'plan' => $ruk->id])
        ->call('openLine')
        ->set('lName', 'Penimbangan balita Desa A')->set('lTargetValue', '25')->set('lTargetUnit', 'balita')
        ->set('lRegion', (string) $regionA)->set('lMonths', ['3', '9'])->set('lCost', '400.000')
        ->call('saveLine')
        ->assertSee('Penimbangan balita Desa A')->assertSee('Rp400.000')
        ->call('submit');
    expect($ruk->refresh()->status)->toBe(ActivityPlanStatus::Submitted);

    pkm5As($this->pkm, SimRole::PuskesmasHead);
    Livewire::actingAs($this->student)->test(PlanShow::class, ['workspace' => $this->pkm, 'plan' => $ruk->id])
        ->assertSee('Setujui')->assertDontSee('Tambah baris')
        ->call('openDecision', false)
        ->call('decide')
        ->assertDispatched('toast-show')
        ->set('decisionNote', 'Tambahkan tujuan kegiatan.')
        ->call('decide');
    expect($ruk->refresh()->status)->toBe(ActivityPlanStatus::Returned)->and($ruk->decision_note)->toBe('Tambahkan tujuan kegiatan.');

    pkm5As($this->pkm, SimRole::ProgramPic);
    Livewire::actingAs($this->student)->test(PlanShow::class, ['workspace' => $this->pkm, 'plan' => $ruk->id])
        ->assertSee('Tambahkan tujuan kegiatan.')
        ->call('submit');

    pkm5As($this->pkm, SimRole::PuskesmasHead);
    Livewire::actingAs($this->student)->test(PlanShow::class, ['workspace' => $this->pkm, 'plan' => $ruk->id])
        ->call('openDecision', true)
        ->call('decide');
    expect($ruk->refresh()->status)->toBe(ActivityPlanStatus::Approved);

    pkm5As($this->pkm, SimRole::ProgramPic);
    Livewire::actingAs($this->student)->test(PlanShow::class, ['workspace' => $this->pkm, 'plan' => $ruk->id])
        ->assertSee('Susun RPK dari RUK')
        ->call('buildRpk');
    $rpk = inWorkspace($this->pkm, fn () => SimActivityPlan::query()->where('source_plan_id', $ruk->id)->sole());
    $lines = inWorkspace($this->pkm, fn () => SimActivityPlanLine::query()->where('sim_activity_plan_id', $rpk->id)->orderBy('position')->get());
    expect($rpk->plan_number)->toBe('RPK-0002')->and($lines)->toHaveCount(2);

    $page = Livewire::actingAs($this->student)->test(PlanShow::class, ['workspace' => $this->pkm, 'plan' => $rpk->id])
        ->assertSee('2 baris')->assertSee('belum bertanggal')
        ->call('submit')
        ->assertDispatched('toast-show');
    expect($rpk->refresh()->status)->toBe(ActivityPlanStatus::Draft);

    foreach ($lines as $i => $line) {
        $page->call('openLine', $line->id)
            ->assertSet('lRukLine', (string) $line->ruk_line_id)
            ->set('lDate', $i === 0 ? '2028-03-14' : '2028-09-12')
            ->call('saveLine');
    }
    $page->call('submit');
    expect($rpk->refresh()->status)->toBe(ActivityPlanStatus::Submitted);

    $this->actingAs($this->student)->get(route('sim.puskesmas.plan.print', [$this->pkm, $rpk->id]))->assertOk()
        ->assertSee('Rencana Pelaksanaan Kegiatan (RPK)')->assertSee('14 Mar 2028')->assertSee('Kepala Puskesmas')->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
    $this->get(route('sim.puskesmas.calendar.print', [$this->pkm, 'bulan' => '2027-02']))->assertOk()->assertSee('Kalender Kegiatan')->assertSee('Penimbangan balita Posyandu Melati 1');
});

test('kegiatan dicatat pada baris RPK lewat layar, peserta dicentang dari register, kalender dan hasil kerja ikut berubah', function () {
    pkm5As($this->pkm, SimRole::PuskesmasOfficer);
    $line = inWorkspace($this->pkm, fn () => SimActivityPlanLine::query()->whereDate('planned_on', '2027-02-17')->firstOrFail());

    Livewire::actingAs($this->student)->test(ActivityIndex::class, ['workspace' => $this->pkm])
        ->assertSee('Catat kegiatan')
        ->call('openActivityForm')
        ->set('aPlanLine', (string) $line->id)
        ->assertSet('aKind', $line->activity_kind)
        ->assertSet('aRegion', (string) $line->sim_region_id)
        ->set('aResult', 'Balita ditimbang (catatan latihan).')
        ->call('saveActivity');

    $activity = inWorkspace($this->pkm, fn () => SimProgramActivity::query()->where('sim_activity_plan_line_id', $line->id)->sole());
    expect($activity->activity_number)->toBe('KGT-0007')->and($activity->held_on->toDateString())->toBe('2027-02-15');

    $targets = inWorkspace($this->pkm, fn () => SimProgramTarget::query()->active()->where('sim_region_id', $line->sim_region_id)
        ->where('sim_network_unit_id', $line->sim_network_unit_id)->orderBy('target_number')->limit(2)->get());

    $page = Livewire::actingAs($this->student)->test(ActivityShow::class, ['workspace' => $this->pkm, 'activity' => $activity->id])
        ->call('openAddParticipants')
        ->assertSee($targets[0]->target_number)
        ->set('picked', $targets->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->call('addParticipants')
        ->assertSee($targets[1]->target_number);

    $participant = inWorkspace($this->pkm, fn () => SimActivityParticipant::query()->where('sim_program_activity_id', $activity->id)->where('sim_program_target_id', $targets[0]->id)->sole());
    $page->call('openParticipant', $participant->id)
        ->set('pReferred', true)
        ->call('saveParticipant')
        ->assertDispatched('toast-show')
        ->set('pDestination', 'Poli KIA-KB')
        ->call('saveParticipant')
        ->assertSee('Dirujuk ke Poli KIA-KB')
        ->call('openParticipant')
        ->set('pName', 'Balita tamu (fiktif)')
        ->call('saveParticipant')
        ->assertSee('Balita tamu (fiktif)')->assertSee('tanpa pengenal')
        ->assertSee('RPK-0001')->assertSee('RUK-0001');

    expect(inWorkspace($this->pkm, fn () => SimActivityParticipant::query()->where('sim_program_activity_id', $activity->id)->count()))->toBe(3);

    pkm5As($this->pkm, SimRole::DataManager);
    $this->actingAs($this->student)->get(route('sim.puskesmas.plans', [$this->pkm, 'tab' => 'kalender', 'bulan' => '2027-02']))->assertOk()->assertSee('KGT-0007');

    $outputs = collect((new WorkSummary($this->pkm->refresh()))->outputs())->pluck('value', 'label');
    expect($outputs['Kegiatan program dicatat (U-06)'])->toBe(1);
});

test('laporan bulanan disimpan, difinalkan Pengelola Data, lalu dievaluasi dengan RTL sampai final', function () {
    pkm5As($this->pkm, SimRole::DataManager);
    $regionB = pkm5Region($this->pkm, 'DS-B');

    Livewire::actingAs($this->student)->test(ReportIndex::class, ['workspace' => $this->pkm, 'month' => '2027-01'])
        ->call('openSave')
        ->call('save');
    $report = inWorkspace($this->pkm, fn () => SimReport::query()->sole());
    expect($report->title)->toBe('Laporan bulanan IND-01 Januari 2027');

    $page = Livewire::actingAs($this->student)->test(ReportShow::class, ['workspace' => $this->pkm, 'report' => $report->id])
        ->assertSee('V-3')->assertSee('Peringatan')
        ->call('finalize')
        ->assertDispatched('toast-show');
    expect($report->refresh()->status)->toBe(ReportStatus::Draft);

    $page->set('notes', 'Penyebut Desa B memuat satu sasaran ganda (SAS-0057 & SAS-0101); dirapikan bulan depan.')
        ->call('saveNotes')
        ->call('finalize');
    expect($report->refresh()->status)->toBe(ReportStatus::Final);

    $this->actingAs($this->student)->get(route('sim.puskesmas.report.print', [$this->pkm, $report->id]))->assertOk()
        ->assertSee('Program &amp; indikator', false)->assertSee('V-3')->assertSee('Mengetahui')->assertSee('Kepala Puskesmas')->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
    $csv = $this->get(route('sim.puskesmas.report.export', [$this->pkm, $report->id, 'csv']))->assertOk()->streamedContent();
    expect($csv)->toContain('Pemeriksaan sebelum final')->toContain('Desa/kelurahan')->toContain('DATA SIMULASI');
    $this->get(route('sim.puskesmas.summary.print', [$this->pkm, 'bulan' => '2027-01']))->assertOk()->assertSee('Profil Ringkas Puskesmas Januari 2027')->assertSee('Kepala Puskesmas');
    expect($this->get(route('sim.puskesmas.summary.export', [$this->pkm, 'csv', 'bulan' => '2027-01']))->assertOk()->streamedContent())->toContain('Capaian program');

    // Evaluasi oleh Penanggung Jawab Program.
    pkm5As($this->pkm, SimRole::ProgramPic);
    Livewire::actingAs($this->student)->test(EvaluationIndex::class, ['workspace' => $this->pkm])
        ->call('openCreate')
        ->assertSet('newMonth', '2027-01')
        ->call('create');
    $evaluation = inWorkspace($this->pkm, fn () => SimProgramEvaluation::query()->sole());

    $sheet = Livewire::actingAs($this->student)->test(EvaluationShow::class, ['workspace' => $this->pkm, 'evaluation' => $evaluation->id])
        ->assertSee('Desa B')->assertSee('Belum ada RTL untuk')
        ->call('finalize')
        ->assertDispatched('toast-show')
        ->set('meetingOn', '2027-02-05')->set('meetingNotes', 'Lokakarya mini bulanan (fiktif).')
        ->set('constraints.'.$regionB, 'Banyak balita tidak hadir karena jadwal bentrok panen.')
        ->call('saveSheet')
        ->call('openAction', null, $regionB)
        ->assertSet('rProblem', 'Banyak balita tidak hadir karena jadwal bentrok panen.')
        ->set('rAction', 'Sweeping balita yang tidak hadir bersama kader.')->set('rDue', '2027-03-31')
        ->call('saveAction')
        ->assertSee('RTL-0001')
        ->call('finalize');
    expect($evaluation->refresh()->status)->toBe(ProgramEvaluationStatus::Final);

    $action = inWorkspace($this->pkm, fn () => SimFollowUpAction::query()->sole());
    $sheet->call('openStatus', $action->id)
        ->set('sStatus', 'done')->set('sNote', '')
        ->call('saveStatus')
        ->assertDispatched('toast-show')
        ->set('sNote', 'Sweeping selesai, 6 balita ditimbang di rumah (fiktif).')
        ->call('saveStatus');
    expect($action->refresh()->status)->toBe(FollowUpStatus::Done);

    $this->get(route('sim.puskesmas.evaluation.print', [$this->pkm, $evaluation->id]))->assertOk()
        ->assertSee('Lembar Evaluasi EVL-0001')->assertSee('RTL-0001')->assertSee('Kepala Puskesmas')->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
    expect($this->get(route('sim.puskesmas.evaluation.export', [$this->pkm, $evaluation->id, 'csv']))->assertOk()->streamedContent())->toContain('RTL-0001');

    // Penelusuran kegiatan Januari kini lengkap sampai laporan dan evaluasi.
    $activity = inWorkspace($this->pkm, fn () => SimProgramActivity::query()->where('activity_number', 'KGT-0001')->firstOrFail());
    $this->get(route('sim.puskesmas.activity', [$this->pkm, $activity->id]))->assertOk()
        ->assertSee('Laporan bulanan IND-01 Januari 2027')->assertSee('EVL-0001');
    $this->get(route('sim.puskesmas.evaluations', [$this->pkm, 'tab' => 'rtl']))->assertOk()->assertSee('RTL-0001')->assertSee('Selesai');
});

test('laporan cakupan program terbaca di U-03 ruang Puskesmas dan tidak ditawarkan di ruang rumah sakit', function () {
    pkm5As($this->pkm, SimRole::DataManager);
    $this->actingAs($this->student);

    $this->get(route('sim.reports.recap', [$this->pkm, 'jenis' => 'program_coverage', 'bulan' => '2027-01']))->assertOk()
        ->assertSee('Cakupan program (U-06)')->assertSee('Desa B')->assertSee('Pemeriksaan kelengkapan angka dan penyebut')->assertDontSee('Hari perawatan');
    $this->get(route('sim.reports.recap.print', [$this->pkm, 'jenis' => 'program_coverage', 'bulan' => '2027-01']))->assertOk()
        ->assertSee('Program &amp; indikator', false)->assertSee('Desa A');
    $this->get(route('sim.reports.dashboard', $this->pkm))->assertOk()->assertSee('Cakupan program (U-06)')->assertSee('Cakupan IND-01');

    Livewire::actingAs($this->student)->test(Recap::class, ['workspace' => $this->pkm])
        ->set('type', 'program_coverage')->set('month', '2027-01')
        ->call('openSave')
        ->call('save');
    expect(inWorkspace($this->pkm, fn () => SimReport::query()->sole())->filters['indicator'])->not->toBeNull();

    $hospital = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 1, groupSize: 1, roles: [SimRole::Analyst]);
    app(PrepareSession::class)->handle($hospital, $hospital->practicumClass->lecturer);
    $rs = $hospital->workspaces()->firstOrFail();
    $this->actingAs($rs->members()->firstOrFail());
    pkm5As($rs, SimRole::Analyst);
    $this->get(route('sim.reports.recap', $rs))->assertOk()->assertDontSee('Cakupan program (U-06)');
    $this->get(route('sim.reports.dashboard', $rs))->assertOk()->assertDontSee('Cakupan program (U-06)');
    $this->get(route('sim.puskesmas.plans', $rs))->assertNotFound();
});

test('halaman lanjutan U-06 mengikuti peran: kasir ditolak, petugas & dosen hanya membaca', function () {
    pkm5As($this->pkm, SimRole::Cashier);
    $this->actingAs($this->student);
    foreach (['sim.puskesmas.plans', 'sim.puskesmas.reports', 'sim.puskesmas.evaluations'] as $route) {
        $this->get(route($route, $this->pkm))->assertForbidden();
    }

    pkm5As($this->pkm, SimRole::PuskesmasOfficer);
    $ruk = pkm5Plan($this->pkm, 'RUK-0001');
    $this->get(route('sim.puskesmas.plans', $this->pkm))->assertOk()->assertDontSee('Susun RUK baru');
    $this->get(route('sim.puskesmas.plan', [$this->pkm, $ruk->id]))->assertOk()->assertDontSee('Ajukan')->assertDontSee('Setujui');
    $this->get(route('sim.puskesmas.reports', $this->pkm))->assertOk()->assertDontSee('Simpan sebagai draf laporan');

    $this->actingAs($this->lecturer)->get(route('sim.puskesmas.plans', $this->pkm))->assertOk()->assertDontSee('Susun RUK baru');
    $this->actingAs($this->lecturer)->get(route('sim.puskesmas.evaluations', $this->pkm))->assertOk()->assertDontSee('Susun lembar evaluasi');
    $activity = inWorkspace($this->pkm, fn () => SimProgramActivity::query()->where('activity_number', 'KGT-0001')->firstOrFail());
    $this->actingAs($this->lecturer)->get(route('sim.puskesmas.activity', [$this->pkm, $activity->id]))->assertOk()->assertDontSee('Tambah peserta dari register');
});

test('paket Puskesmas tetap konsisten bila dimuat akhir Desember atau bulan Januari', function () {
    // Akhir Desember: baris RPK yang jatuh tahun depan digeser ke 31 Desember tahun rencana.
    $this->travelTo(now()->setDate(2027, 12, 29)->setTime(9, 0));
    $december = puskesmasWorkspace();
    inWorkspace($december, function () {
        $rpk = SimActivityPlan::query()->where('plan_number', 'RPK-0001')->firstOrFail();
        $dates = SimActivityPlanLine::query()->where('sim_activity_plan_id', $rpk->id)->pluck('planned_on')->map->toDateString();
        expect($rpk->year)->toBe(2027)
            ->and($dates->filter(fn ($d) => $d > '2027-12-31'))->toBeEmpty()
            ->and($dates->filter(fn ($d) => $d === '2027-12-31'))->toHaveCount(4);
    });

    // Januari: rencana milik tahun lalu (tahun "bulan lalu"), baris tahun berjalan dilewati, tabel sasaran untuk kedua tahun.
    $this->travelTo(now()->setDate(2028, 1, 15)->setTime(9, 0));
    $january = puskesmasWorkspace();
    inWorkspace($january, function () {
        $rpk = SimActivityPlan::query()->where('plan_number', 'RPK-0001')->firstOrFail();
        $dates = SimActivityPlanLine::query()->where('sim_activity_plan_id', $rpk->id)->pluck('planned_on')->map->toDateString();
        expect($rpk->year)->toBe(2027)
            ->and(SimActivityPlan::query()->where('plan_number', 'RUK-0001')->value('year'))->toBe(2027)
            ->and($dates)->toHaveCount(5)
            ->and($dates->every(fn ($d) => str_starts_with($d, '2027-12')))->toBeTrue()
            ->and(SimTargetEstimate::query()->distinct()->pluck('year')->sort()->values()->all())->toBe([2027, 2028]);

        $result = app(CoverageCalculator::class)->calculate(
            SimProgramIndicator::query()->where('code', 'IND-01')->firstOrFail(),
            CarbonImmutable::parse('2027-12-01'),
        );
        expect($result->total->numerator)->toBe(78)->and($result->total->denominator)->toBe(101);
    });
});
