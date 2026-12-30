<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\MeasurementStatus;
use App\Enums\ScenarioMode;
use App\Enums\SimRole;
use App\Livewire\Simulation\Quality\DashboardIndex;
use App\Livewire\Simulation\Quality\IndicatorIndex;
use App\Livewire\Simulation\Quality\IndicatorShow;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityTrendNote;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Simulation\Quality\QualityMasterTemplate;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/*
 * U-04 Mutu, tampilan indikator (langkah 27-3): Dashboard Mutu, Indikator Mutu (pengukuran, kamus, impor),
 * detail indikator dengan Telusuri & analisis tren, cetak & ekspor. Tanggal uji 15 Feb 2027 → bulan lalu Januari 2027.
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
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;
    $this->actingAs($this->student);
});

function qpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function qpIndicator(SimWorkspace $ws, string $code): SimQualityIndicator
{
    return inWorkspace($ws, fn () => SimQualityIndicator::query()->where('code', $code)->firstOrFail());
}

function qpDraft(SimWorkspace $ws, string $code, ?string $unit = null): SimQualityMeasurement
{
    return inWorkspace($ws, function () use ($code, $unit) {
        $indicator = SimQualityIndicator::query()->where('code', $code)->firstOrFail();

        return SimQualityMeasurement::query()->where('sim_quality_indicator_id', $indicator->id)
            ->where('sim_quality_unit_id', $unit === null ? $indicator->sim_quality_unit_id : SimQualityUnit::query()->where('name', $unit)->value('id'))
            ->whereDate('period_start', '2027-01-01')->firstOrFail();
    });
}

test('menu Mutu tampil untuk Tim Mutu dengan Dashboard dan Indikator berisi paket', function () {
    qpAs($this->ws, SimRole::QualityTeam);

    $this->get(route('sim.quality.dashboard', $this->ws))->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Mutu (U-04)', 'Dashboard Mutu', 'Indikator Mutu'])
        ->assertSee(['Januari 2027', 'Indikator aktif', 'Perlu perhatian', 'Per unit pengelola', 'INM-01', 'Kepatuhan']);

    $this->get(route('sim.quality.indicators', $this->ws))->assertOk()
        ->assertSee(['Lembar pengumpulan data dari unit', '38 peluang', 'Ambil dari data aplikasi', 'Validasi', 'Isi pengukuran', 'INM-06']);
    $this->get(route('sim.quality.indicators', [$this->ws, 'tab' => 'kamus']))->assertOk()->assertSee(['Tambah indikator', 'Nonaktifkan', 'REG-01']);
    $this->get(route('sim.quality.indicators', [$this->ws, 'tab' => 'kamus', 'aktif' => 'nonaktif']))->assertOk()->assertSee(['HD-01', 'Aktifkan']);
    $this->get(route('sim.quality.indicators', [$this->ws, 'tab' => 'impor']))->assertOk()->assertSee(['Unduh master (.xlsx)', 'Impor master', 'Belum ada impor']);
});

test('Kepala Unit mengisi INM-01 IGD dari lembar pengumpulan data dan Tim Mutu memvalidasi sampai rekap RS', function () {
    $inm01 = qpIndicator($this->ws, 'INM-01');
    $igd = inWorkspace($this->ws, fn () => SimQualityUnit::query()->where('name', 'Instalasi Gawat Darurat (IGD)')->firstOrFail());

    qpAs($this->ws, SimRole::UnitHead);
    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])
        ->assertDontSee('Tambah indikator')
        ->call('openMeasurement', $inm01->id, 20270101)->assertSet('mUnit', (string) $igd->id) // unit sumber yang belum diisi
        ->set('mNumerator', '31')->set('mDenominator', '38')->set('mComplete', true)
        ->call('saveMeasurement')->assertHasNoErrors();

    expect((float) qpDraft($this->ws, 'INM-01', 'Instalasi Gawat Darurat (IGD)')->result)->toBeGreaterThan(81.5);

    // Kepala Unit tidak bisa memvalidasi (tombol tidak tampil, tindakan ditolak).
    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])
        ->call('validateMeasurement', qpDraft($this->ws, 'INM-01', 'Rawat Inap')->id);
    expect(qpDraft($this->ws, 'INM-01', 'Rawat Inap')->status)->toBe(MeasurementStatus::Draft);

    qpAs($this->ws, SimRole::QualityTeam);
    $page = Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws]);
    foreach (['Instalasi Gawat Darurat (IGD)', 'Rawat Inap', 'Rawat Jalan'] as $unit) {
        $page->call('validateMeasurement', qpDraft($this->ws, 'INM-01', $unit)->id);
    }
    expect(qpDraft($this->ws, 'INM-01', 'Rawat Jalan')->status)->toBe(MeasurementStatus::Validated);

    Livewire::test(DashboardIndex::class, ['workspace' => $this->ws])
        ->assertSee(['84,13%', 'Turun 3 periode']);

    // Buka validasi wajib alasan.
    Livewire::test(IndicatorShow::class, ['workspace' => $this->ws, 'indicator' => $inm01->id])
        ->call('openUnvalidate', qpDraft($this->ws, 'INM-01', 'Rawat Jalan')->id)
        ->call('unvalidateMeasurement')->assertHasErrors('uReason')
        ->set('uReason', 'Cocokkan ulang dengan formulir observasi.')->call('unvalidateMeasurement')->assertHasNoErrors();
    expect(qpDraft($this->ws, 'INM-01', 'Rawat Jalan')->status)->toBe(MeasurementStatus::Draft);
});

test('indikator otomatis diambil dari data aplikasi lalu ditelusuri, dan analisis tren disimpan', function () {
    $reg01 = qpIndicator($this->ws, 'REG-01');
    qpAs($this->ws, SimRole::QualityTeam);

    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])->call('fetchAuto', $reg01->id, '2027-01-01');
    $measurement = qpDraft($this->ws, 'REG-01');
    $ref = $measurement->source_refs['denominator'][0];

    Livewire::test(IndicatorShow::class, ['workspace' => $this->ws, 'indicator' => $reg01->id])
        ->assertSee(['Diambil dari data aplikasi', 'U-01 Pendaftaran', 'Telusuri'])
        ->set('trace', $measurement->id)
        ->assertSee(['Telusuri ke sumber', 'No. kunjungan', $ref, 'Tidak memenuhi kriteria'])
        ->call('openNote', '2027-01-01')->set('noteText', 'Kelengkapan identitas stabil di atas target.')->call('saveNote');

    expect(inWorkspace($this->ws, fn () => SimQualityTrendNote::query()->where('sim_quality_indicator_id', $reg01->id)->value('note')))->toContain('stabil');
});

test('Tim Mutu mengubah kamus, mengaktifkan indikator, dan mengimpor master; kesalahan impor ditampilkan per baris', function () {
    qpAs($this->ws, SimRole::QualityTeam);
    $inm06 = qpIndicator($this->ws, 'INM-06');

    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'kamus')
        ->call('openIndicator', $inm06->id)->assertSet('form.operator', '≤')->assertSet('form.target', '5')
        ->set('form.target', '4')->call('saveIndicator')->assertHasNoErrors()
        ->call('toggleActive', qpIndicator($this->ws, 'HD-01')->id);

    expect((float) qpIndicator($this->ws, 'INM-06')->target_value)->toBe(4.0)
        ->and(qpIndicator($this->ws, 'HD-01')->is_active)->toBeTrue();

    // Livewire menghapus berkas unggahan sementara yang "lebih tua" dari sehari; jam uji dikembalikan agar tidak terhapus.
    $this->travelBack();
    $bad = UploadedFile::fake()->createWithContent('master.csv', "\xEF\xBB\xBF".implode(',', array_values(QualityMasterTemplate::HEADERS))."\nUJI-01,Unit Uji,Uji,INM,>,80,%,Bulanan,A,B,(A ÷ B) × 100,,,\n");
    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])
        ->call('openImport')->set('file', $bad)->call('submitImport')
        ->assertSet('importErrors.0.row', 2)
        ->assertSee('Operator target harus');

    $good = UploadedFile::fake()->createWithContent('master.csv', "\xEF\xBB\xBF".implode(',', array_values(QualityMasterTemplate::HEADERS))."\nUJI-01,Unit Uji,Indikator uji,Internal simulasi,≥,80,%,Bulanan,A,B,(A ÷ B) × 100,,,\n");
    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])
        ->call('openImport')->set('file', $good)->call('submitImport')->assertSet('importErrors', [])
        ->set('tab', 'impor')->assertSee(['master.csv', 'Unit Uji']);

    expect(qpIndicator($this->ws, 'UJI-01')->is_active)->toBeTrue();
});

test('cetak dan ekspor indikator mutu memuat label simulasi dan format master Bu Arum', function () {
    qpAs($this->ws, SimRole::QualityTeam);
    $inm01 = qpIndicator($this->ws, 'INM-01');

    $this->get(route('sim.quality.dictionary.print', $this->ws))->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Kamus Indikator Mutu', 'INM-06']);
    $this->get(route('sim.quality.indicator.print', [$this->ws, $inm01->id]))->assertOk()->assertSee(['Lembar Indikator Mutu', 'Tren capaian rumah sakit', 'Pengukuran per unit']);
    $this->get(route('sim.quality.dashboard.print', $this->ws))->assertOk()->assertSee(['Rekap Capaian Indikator Mutu', 'Per unit pengelola']);

    $csv = $this->get(route('sim.quality.master.export', [$this->ws, 'csv']))->assertOk()->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBF".'Kode,"Unit pengelola","Nama indikator"')
        ->and($csv)->toContain('INM-06')->and($csv)->toContain('≤,5,%');

    $this->get(route('sim.quality.master.export', [$this->ws, 'xlsx']))->assertOk()->assertDownload();
    $lines = $this->get(route('sim.quality.measurements.export', [$this->ws, 'csv']).'?bulan=2027-01')->assertOk()->streamedContent();
    expect($lines)->toContain('DATA SIMULASI')->and($lines)->toContain('INM-06')->and($lines)->toContain('Januari 2027');
});

test('akses menu Mutu mengikuti peran: Auditor & Pimpinan membaca, petugas loket ditolak, dosen membaca', function () {
    qpAs($this->ws, SimRole::Auditor);
    $this->get(route('sim.quality.indicators', $this->ws))->assertOk()->assertDontSee('Ambil dari data aplikasi')->assertDontSee('Isi pengukuran');

    qpAs($this->ws, SimRole::Executive);
    $this->get(route('sim.quality.dashboard', $this->ws))->assertOk();
    $this->get(route('sim.quality.indicators', $this->ws))->assertOk()->assertDontSee('Validasi</');

    qpAs($this->ws, SimRole::FrontDesk);
    $this->get(route('sim.quality.dashboard', $this->ws))->assertForbidden();
    $this->get(route('sim.quality.indicators', $this->ws))->assertForbidden();
    $this->get(route('sim.quality.master.export', [$this->ws, 'csv']))->assertForbidden();
    $this->get(route('sim.registration', $this->ws))->assertOk()->assertSee(['Mutu (U-04)', 'Insiden Keselamatan Pasien'])->assertDontSee(['Dashboard Mutu', 'Tindak Lanjut Perbaikan']); // semua peran RS boleh melapor insiden

    $this->actingAs($this->lecturer)->get(route('sim.quality.dashboard', $this->ws))->assertOk();
    $this->actingAs($this->lecturer)->get(route('sim.quality.indicators', $this->ws))->assertOk()->assertDontSee('Tambah indikator');
});

test('menu Mutu tidak ada di ruang Puskesmas', function () {
    $session = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 1, groupSize: 1, roles: [SimRole::PuskesmasOfficer]);
    $session->scenario->update(['sim_dataset_id' => puskesmasDataset()->id, 'facility_type' => 'puskesmas']);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session->refresh(), $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);
    $pkm = $session->workspaces()->firstOrFail();

    $this->actingAs($lecturer)->get(route('sim.quality.dashboard', $pkm))->assertNotFound();
    $this->actingAs($lecturer)->get(route('sim.quality.indicators', $pkm))->assertNotFound();
});

test('pengukuran tervalidasi tidak tercapai bisa dibuatkan tindak lanjut, dan Dashboard Mutu meringkas keselamatan & perbaikan', function () {
    qpAs($this->ws, SimRole::QualityTeam);
    $inm06 = qpDraft($this->ws, 'INM-06');
    Livewire::test(IndicatorIndex::class, ['workspace' => $this->ws])->call('validateMeasurement', $inm06->id);
    expect($inm06->refresh()->status)->toBe(MeasurementStatus::Validated);

    $pic = inWorkspace($this->ws, fn () => SimEmployee::query()->where('employee_number', 'PGW-001')->value('id'));
    Livewire::test(IndicatorShow::class, ['workspace' => $this->ws, 'indicator' => qpIndicator($this->ws, 'INM-06')->id])
        ->assertSee('Buat tindak lanjut')
        ->call('actionForMeasurement', $inm06->id)
        ->set('aTitle', 'Telusuri penyebab penundaan operasi')->set('aPic', $pic)->set('aDue', '2027-03-15')
        ->call('saveAction')->assertHasNoErrors();

    $action = inWorkspace($this->ws, fn () => SimQualityAction::query()->where('title', 'Telusuri penyebab penundaan operasi')->firstOrFail());
    expect($action->source_id)->toBe($inm06->id);

    $this->get(route('sim.quality.indicator', [$this->ws, qpIndicator($this->ws, 'INM-06')->id]))->assertOk()->assertSee($action->action_number);
    $this->get(route('sim.quality.dashboard', $this->ws))->assertOk()
        ->assertSee(['Keselamatan pasien', 'Tindak lanjut lewat tenggat', 'TLP-0004', 'temuan terbuka', 'risiko tinggi']);

    // Dasbor operasional U-03 ruang RS memuat kartu kecil indikator mutu.
    qpAs($this->ws, SimRole::Executive);
    $this->get(route('sim.reports.dashboard', $this->ws))->assertOk()->assertSee(['Indikator mutu (U-04)', 'Buka Dashboard Mutu']);
});
