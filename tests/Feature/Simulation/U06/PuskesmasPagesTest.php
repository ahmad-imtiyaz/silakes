<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Puskesmas\RecordVisitToProgram;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Actions\Simulation\Registration\StartService;
use App\Enums\ScenarioMode;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Simulation\Puskesmas\ActivityIndex;
use App\Livewire\Simulation\Puskesmas\ProfileIndex;
use App\Livewire\Simulation\Puskesmas\ProgramIndex;
use App\Livewire\Simulation\Puskesmas\ProgramShow;
use App\Livewire\Simulation\Puskesmas\ServiceRegister;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/*
 * U-06 Puskesmas, tampilan inti (langkah 18-3): Profil Fasilitas & Wilayah, Pendaftaran & Pelayanan Dasar
 * (+ Catat ke program), Profil Program & Indikator, Pencatatan Kegiatan & Sasaran, dan cetaknya.
 * Tanggal uji: Senin 15 Feb 2027 (bulan lalu = Januari 2027).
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

function pkmAs(SimWorkspace $workspace, SimRole $role): void
{
    session(['sim_role.'.$workspace->id => $role->value]);
}

/** Kunjungan balita SIM-000011 (sasaran SAS-0003) di Poli KIA hari ini, sudah dilayani. */
function pkmKiaVisit(SimWorkspace $workspace): SimVisit
{
    return asSimRole($workspace, SimRole::PuskesmasOfficer, function () {
        $visit = app(RegisterVisit::class)->handle(simPatient('SIM-000011'), simUnit('POLI-KIA'), simPayer('JKN'), SimEmployee::query()->where('employee_number', 'PKM-004')->firstOrFail());

        return app(StartService::class)->handle($visit->refresh());
    });
}

test('halaman Puskesmas tampil untuk peran U-06 dengan isi paket', function () {
    pkmAs($this->pkm, SimRole::DataManager);
    $this->actingAs($this->student);

    $this->get(route('sim.puskesmas.profile', $this->pkm))->assertOk()
        ->assertSee('Profil Fasilitas &amp; Wilayah', false)->assertSee('Puskesmas Sukamaju')->assertSee('PKM-SKM')
        ->assertSee('Desa A')->assertSee('Ubah identitas')->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
    $this->get(route('sim.puskesmas.profile', [$this->pkm, 'tab' => 'wilayah']))->assertOk()->assertSee('Posyandu Melati 1')->assertSee('Tambah jejaring');
    $this->get(route('sim.puskesmas.profile', [$this->pkm, 'tab' => 'sasaran']))->assertOk()->assertSee('terdaftar 51')->assertSee('Pendataan kader');
    $this->get(route('sim.puskesmas.services', $this->pkm))->assertOk()->assertSee('Register kunjungan')->assertSee('RSU Sehat Bersama')->assertSee('Sasaran SAS-0003');
    $this->get(route('sim.puskesmas.services', [$this->pkm, 'tab' => 'rujukan']))->assertOk()->assertSee('RSU Sehat Bersama')->assertSee('Rujukan keluar');
    $this->get(route('sim.puskesmas.programs', $this->pkm))->assertOk()->assertSee('Pemantauan Pertumbuhan Balita')->assertSee('IND-01 · target 85%')->assertDontSee('Susun program');

    $program = inWorkspace($this->pkm, fn () => SimProgram::query()->sole());
    $this->get(route('sim.puskesmas.program', [$this->pkm, $program->id]))->assertOk()
        ->assertSee('Kamus indikator')->assertSee('Cakupan balita ditimbang (D/S)')->assertSee('Sasaran terdaftar (register sasaran)')->assertSee('dihitung indikator');

    $this->get(route('sim.puskesmas.activities', $this->pkm))->assertOk()
        ->assertSee('Januari 2027')->assertSee('KGT-0001')->assertSee('RPK-0001')->assertSee('di luar rencana');
    $this->get(route('sim.puskesmas.activities', [$this->pkm, 'tab' => 'sasaran']))->assertOk()
        ->assertSee('Kemungkinan sasaran ganda')->assertSee('Nonaktifkan SAS-0101 sebagai ganda')->assertSee('SAS-0001');
});

test('register kegiatan menunjukkan kunjungan dan orang berbeda (jebakan double_visit)', function () {
    pkmAs($this->pkm, SimRole::ProgramPic);

    Livewire::actingAs($this->student)->test(ActivityIndex::class, ['workspace' => $this->pkm])
        ->assertSet('month', '2027-01')
        // 78 penimbangan Posyandu + 1 penimbangan ulang di Poli KIA + 3 peserta penyuluhan tanpa pengenal.
        ->assertViewHas('totals', fn (array $totals) => $totals['visits'] === 82 && $totals['people'] === 78 && $totals['unidentified'] === 3)
        ->set('program', (string) inWorkspace($this->pkm, fn () => SimProgram::query()->value('id')))
        ->assertViewHas('activities', fn ($activities) => $activities->count() === 6);
});

test('menu Puskesmas tertutup di ruang rumah sakit dan untuk peran tanpa izin', function () {
    $hospital = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 1, groupSize: 1, roles: [SimRole::DataManager]);
    app(PrepareSession::class)->handle($hospital, $hospital->practicumClass->lecturer);
    $rs = $hospital->workspaces()->firstOrFail();
    pkmAs($rs, SimRole::DataManager);
    $this->actingAs($rs->members()->firstOrFail())->get(route('sim.puskesmas.profile', $rs))->assertNotFound();

    pkmAs($this->pkm, SimRole::Cashier);
    $this->actingAs($this->student);
    $this->get(route('sim.puskesmas.profile', $this->pkm))->assertForbidden();
    $this->get(route('sim.puskesmas.services', $this->pkm))->assertForbidden();
    $this->get(route('sim.puskesmas.targets.print', $this->pkm))->assertForbidden();
    $this->get(route('sim.home', $this->pkm))->assertOk()->assertDontSee('Profil Fasilitas');

    pkmAs($this->pkm, SimRole::PuskesmasHead);
    $this->get(route('sim.home', $this->pkm))->assertOk()->assertSee('Puskesmas (U-06)')->assertSee('Sasaran program aktif')->assertDontSee('Tempat tidur kosong');
    $this->get(route('sim.puskesmas.profile', $this->pkm))->assertOk()->assertDontSee('Ubah identitas');
});

test('Pengelola Data mengubah identitas, wilayah, jejaring, dan tabel sasaran lewat layar', function () {
    pkmAs($this->pkm, SimRole::DataManager);

    Livewire::actingAs($this->student)->test(ProfileIndex::class, ['workspace' => $this->pkm])
        ->call('openProfileForm')
        ->assertSet('pCategory', 'Puskesmas non-rawat inap')
        ->set('pPhone', '(021) 555-0199 (fiktif)')
        ->call('saveProfile')
        ->call('openRegionForm')
        ->set('rCode', 'DS-C')->set('rName', 'Kelurahan C')->set('rType', 'urban_village')->set('rPopulation', '1800')->set('rSource', 'Data kelurahan (fiktif)')
        ->call('saveRegion')
        ->assertHasNoErrors();

    $regionId = inWorkspace($this->pkm, fn () => SimRegion::query()->where('code', 'DS-C')->value('id'));
    expect($regionId)->not->toBeNull();

    Livewire::actingAs($this->student)->test(ProfileIndex::class, ['workspace' => $this->pkm])
        ->call('openNetworkForm', null, $regionId)
        ->set('nCode', 'PSY-C1')->set('nName', 'Posyandu Kenanga 1')->set('nCadres', '5')
        ->call('saveNetwork')
        ->set('tab', 'sasaran')
        ->call('openEstimateForm', $regionId, 'balita')
        ->set('eCount', '40')->set('eSource', 'Pendataan kader (fiktif)')
        ->call('saveEstimate')
        ->assertSee('Kelurahan C');

    inWorkspace($this->pkm, function () {
        expect(pkmFacility()->profile['phone'])->toBe('(021) 555-0199 (fiktif)')
            ->and(SimRegion::query()->where('code', 'DS-C')->firstOrFail()->networkUnits()->value('name'))->toBe('Posyandu Kenanga 1');
    });
});

function pkmFacility(): SimFacility
{
    return SimFacility::query()->sole();
}

test('Penanggung Jawab Program menyusun program dan indikator lewat layar', function () {
    pkmAs($this->pkm, SimRole::ProgramPic);
    [$picId, $regionB] = inWorkspace($this->pkm, fn () => [SimEmployee::query()->where('employee_number', 'PKM-007')->value('id'), SimRegion::query()->where('code', 'DS-B')->value('id')]);

    Livewire::actingAs($this->student)->test(ProgramIndex::class, ['workspace' => $this->pkm])
        ->assertSee('Susun program')
        ->call('openProgramForm')
        ->set('prCode', 'PRG-02')->set('prName', 'Pelayanan Kesehatan Lansia')->set('prCluster', 'Klaster 3 – Usia Dewasa dan Lanjut Usia')
        ->set('prProblem', 'Lansia belum diperiksa rutin (fiktif).')->set('prGroup', 'lansia')->set('prRegions', [(string) $regionB])
        ->set('prKinds', [['code' => '', 'name' => 'Pemeriksaan kesehatan lansia']])->set('prPic', (string) $picId)
        ->call('saveProgram')
        ->assertHasNoErrors();

    $program = inWorkspace($this->pkm, fn () => SimProgram::query()->where('code', 'PRG-02')->firstOrFail());

    Livewire::actingAs($this->student)->test(ProgramShow::class, ['workspace' => $this->pkm, 'program' => $program->id])
        ->call('openIndicatorForm')
        ->assertSet('iKinds', ['pemeriksaan_kesehatan_lansia'])
        ->set('iCode', 'IND-02')->set('iName', 'Cakupan lansia diperiksa')->set('iNumerator', 'Lansia diperiksa (orang)')
        ->set('iDenominator', 'Sasaran lansia profil wilayah')->set('iSource', 'estimate')->set('iTarget', '70')->set('iVerification', 'Register posbindu (simulasi)')
        ->call('saveIndicator')
        ->assertSee('Cakupan lansia diperiksa')
        ->assertSee('Angka sasaran profil wilayah');
});

test('kunjungan poli dicatat ke program dan masuk register kegiatan', function () {
    $visit = pkmKiaVisit($this->pkm);
    $programId = inWorkspace($this->pkm, fn () => SimProgram::query()->value('id'));
    pkmAs($this->pkm, SimRole::PuskesmasOfficer);

    Livewire::actingAs($this->student)->test(ServiceRegister::class, ['workspace' => $this->pkm])
        ->assertSee('Catat ke program')
        ->call('openRecordForm', $visit->id)
        ->assertSet('recordProgram', (string) $programId)
        ->assertSet('recordKind', 'weighing')
        ->set('recordNote', 'Ditimbang di Poli KIA')
        ->call('recordToProgram')
        ->assertSee('KGT-0007');

    inWorkspace($this->pkm, function () use ($visit) {
        $activity = SimProgramActivity::query()->where('activity_number', 'KGT-0007')->sole();
        expect($activity->setting->value)->toBe('inside')
            ->and($activity->held_on->toDateString())->toBe('2027-02-15')
            ->and($activity->serviceUnit->code)->toBe('POLI-KIA')
            ->and($activity->executor->employee_number)->toBe('PKM-004')
            ->and($activity->participants()->sole()->sim_visit_id)->toBe($visit->id)
            ->and($activity->participants()->sole()->target->target_number)->toBe('SAS-0003');
    });

    pkmAs($this->pkm, SimRole::ProgramPic);
    Livewire::actingAs($this->student)->test(ActivityIndex::class, ['workspace' => $this->pkm])
        ->assertSet('month', '2027-02')
        ->assertSee('KGT-0007')
        ->assertSee('Poli KIA-KB');
});

test('catat ke program ditolak bila belum dilayani, bukan sasaran, atau sudah dicatat', function () {
    $visit = pkmKiaVisit($this->pkm);

    asSimRole($this->pkm, SimRole::PuskesmasOfficer, function () use ($visit) {
        $program = SimProgram::query()->sole();
        $record = app(RecordVisitToProgram::class);

        $record->handle($visit, $program, 'weighing');
        expect(fn () => $record->handle($visit, $program, 'weighing'))->toThrow(BusinessRuleException::class, 'sudah dicatat')
            ->and(fn () => $record->handle($visit, $program, 'imunisasi'))->toThrow(BusinessRuleException::class, 'jenis kegiatan');

        // Penyuluhan gizi di hari yang sama boleh (jenis lain) dan menambah kegiatan baru.
        $record->handle($visit, $program, 'nutrition_counseling');
        expect(SimProgramActivity::query()->whereDate('held_on', '2027-02-15')->count())->toBe(2);

        $adult = app(RegisterVisit::class)->handle(simPatient('SIM-000004'), simUnit('POLI-KIA'), simPayer('JKN'), SimEmployee::query()->where('employee_number', 'PKM-004')->firstOrFail());
        expect(fn () => $record->handle($adult, $program, 'weighing'))->toThrow(BusinessRuleException::class, 'belum dilayani');
        app(StartService::class)->handle($adult->refresh());
        expect(fn () => $record->handle($adult->refresh(), $program, 'weighing'))->toThrow(BusinessRuleException::class, 'belum tertaut');

        expect(SimActivityParticipant::query()->whereNotNull('sim_visit_id')->count())->toBe(3); // 1 riwayat + 2 baru
    });

    expect(fn () => asSimRole($this->pkm, SimRole::DataManager, fn () => app(RecordVisitToProgram::class)->handle($visit, SimProgram::query()->sole(), 'weighing')))
        ->toThrow(AuthorizationException::class);
});

test('Pengelola Data merapikan sasaran ganda dari register sasaran', function () {
    pkmAs($this->pkm, SimRole::DataManager);
    [$duplicate, $original] = inWorkspace($this->pkm, fn () => [SimProgramTarget::query()->where('target_number', 'SAS-0101')->value('id'), SimProgramTarget::query()->where('target_number', 'SAS-0057')->value('id')]);

    Livewire::actingAs($this->student)->test(ActivityIndex::class, ['workspace' => $this->pkm, 'tab' => 'sasaran'])
        ->set('tab', 'sasaran')
        ->call('openDeactivate', $duplicate, $original)
        ->assertSet('statusOriginal', (string) $original)
        ->set('statusReason', 'Didata dua kali di Posyandu Anggrek 2')
        ->call('deactivate')
        ->assertDontSee('Kemungkinan sasaran ganda')
        ->set('status', 'nonaktif')
        ->assertSee('ganda dari SAS-0057');

    pkmAs($this->pkm, SimRole::PuskesmasOfficer);
    $regionA = inWorkspace($this->pkm, fn () => SimRegion::query()->where('code', 'DS-A')->value('id'));
    Livewire::actingAs($this->student)->test(ActivityIndex::class, ['workspace' => $this->pkm])
        ->set('tab', 'sasaran')
        ->call('openTargetForm')
        ->set('tName', 'Raka Pratama')->set('tSex', 'male')->set('tBirth', '2025-11-02')->set('tGuardian', 'Ibu Wulan (fiktif)')->set('tRegion', (string) $regionA)
        ->call('saveTarget')
        ->assertHasNoErrors()
        ->call('openDeactivate', $duplicate)
        ->assertSet('statusTargetId', null); // Petugas Puskesmas tidak boleh merapikan register

    expect(inWorkspace($this->pkm, fn () => SimProgramTarget::query()->where('name', 'Raka Pratama')->value('target_number')))->toBe('SAS-0102');
});

test('cetak U-06 memuat label simulasi dan isi register', function () {
    pkmAs($this->pkm, SimRole::DataManager);
    $this->actingAs($this->student);
    $program = inWorkspace($this->pkm, fn () => SimProgram::query()->sole());

    $this->get(route('sim.puskesmas.profile.print', [$this->pkm, 'tahun' => 2027]))->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')->assertSee('Profil Wilayah &amp; Tabel Sasaran', false)->assertSee('Posyandu Anggrek 1 (4 kader)')->assertSee('50 <span class="text-muted">/ 51</span>', false)
        ->assertSee('logo-puskesmas-simulasi');
    $this->get(route('sim.puskesmas.services.print', [$this->pkm, 'mulai' => '2027-01-01', 'sampai' => '2027-02-15']))->assertOk()
        ->assertSee('Register Kunjungan &amp; Rujukan', false)->assertSee('Rujukan keluar (1)')->assertSee('SAS-0003');
    $this->get(route('sim.puskesmas.program.print', [$this->pkm, $program->id]))->assertOk()
        ->assertSee('Kamus indikator')->assertSee('85% · bulanan');
    $this->get(route('sim.puskesmas.targets.print', [$this->pkm, 'kelompok' => 'balita']))->assertOk()
        ->assertSee('Register Sasaran Balita')->assertSee('101 orang');
    $this->get(route('sim.puskesmas.activities.print', [$this->pkm, 'bulan' => '2027-01']))->assertOk()
        ->assertSee('Register Kegiatan Program')->assertSee('Januari 2027')->assertSee('+3 tanpa pengenal');
});

test('dosen pengampu membaca halaman Puskesmas tanpa tombol ubah', function () {
    $this->actingAs($this->lecturer)->get(route('sim.puskesmas.activities', [$this->pkm, 'tab' => 'sasaran']))->assertOk()
        ->assertSee('SAS-0101')->assertDontSee('Data sasaran baru');
    $this->actingAs($this->lecturer)->get(route('sim.puskesmas.profile', $this->pkm))->assertOk()->assertDontSee('Ubah identitas');
});
