<?php

use App\Actions\Simulation\Quality\DeleteQualityMeasurement;
use App\Actions\Simulation\Quality\FetchAutoMeasurement;
use App\Actions\Simulation\Quality\ImportQualityMaster;
use App\Actions\Simulation\Quality\RecordQualityMeasurement;
use App\Actions\Simulation\Quality\SaveQualityIndicator;
use App\Actions\Simulation\Quality\SaveQualityTrendNote;
use App\Actions\Simulation\Quality\SetQualityIndicatorActive;
use App\Actions\Simulation\Quality\UnvalidateQualityMeasurement;
use App\Actions\Simulation\Quality\ValidateQualityMeasurement;
use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementSource;
use App\Enums\MeasurementStatus;
use App\Enums\QualityCategory;
use App\Enums\QualityPeriodType;
use App\Enums\SimRole;
use App\Enums\TargetOperator;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityImport;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityTrendNote;
use App\Models\Simulation\SimQualityUnit;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuQualityData;
use App\Simulation\Quality\Achievement;
use App\Simulation\Quality\QualityDashboard;
use App\Simulation\Quality\QualityImportFailed;
use App\Simulation\Quality\QualityMasterTemplate;
use App\Simulation\Quality\QualityPeriod;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;

/*
 * U-04 Mutu & Keselamatan Pasien, bagian indikator (langkah 27-2). Rancangan: docs/erd/21-u04-mutu.md.
 * Tanggal uji 15 Feb 2027 → bulan lalu = Januari 2027, semester lalu = Semester II 2026.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function qiIndicator(SimWorkspace $ws, string $code): SimQualityIndicator
{
    return inWorkspace($ws, fn () => SimQualityIndicator::query()->where('code', $code)->firstOrFail());
}

function qiUnit(SimWorkspace $ws, string $name): SimQualityUnit
{
    return inWorkspace($ws, fn () => SimQualityUnit::query()->where('name', $name)->firstOrFail());
}

/** Pengukuran satu indikator + unit pada bulan/semester tertentu. */
function qiMeasurement(SimWorkspace $ws, string $code, ?string $unit, string $periodStart): ?SimQualityMeasurement
{
    return inWorkspace($ws, function () use ($code, $unit, $periodStart) {
        $indicator = SimQualityIndicator::query()->where('code', $code)->firstOrFail();

        return SimQualityMeasurement::query()
            ->where('sim_quality_indicator_id', $indicator->id)
            ->where('sim_quality_unit_id', $unit === null ? $indicator->sim_quality_unit_id : SimQualityUnit::query()->where('name', $unit)->value('id'))
            ->whereDate('period_start', $periodStart)
            ->first();
    });
}

function qiValidate(SimWorkspace $ws, SimQualityMeasurement $measurement): SimQualityMeasurement
{
    return asSimRole($ws, SimRole::QualityTeam, fn () => app(ValidateQualityMeasurement::class)->handle($measurement))->refresh();
}

/** CSV master (format Bu Arum: UTF-8 BOM, koma, desimal titik) dari baris master paket + baris tambahan. */
function qiMasterCsv(array $extra = [], ?callable $mutate = null): string
{
    $rows = RsuQualityData::payload()['quality']['indicators'];
    if ($mutate !== null) {
        $rows = array_map($mutate, $rows);
    }

    $path = tempnam(sys_get_temp_dir(), 'qim').'.csv';
    $out = fopen($path, 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_values(QualityMasterTemplate::HEADERS), ',', '"', '');
    $operator = fn (string $value) => $value === 'gte' ? '≥' : ($value === 'lte' ? '≤' : $value);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['code'], $row['unit'], $row['name'], $row['category'] === 'inm' ? 'INM' : 'Internal simulasi', $operator($row['target_operator']),
            $row['target_value'], $row['unit_label'], $row['period_type'] === 'semester' ? 'Semesteran' : 'Bulanan',
            $row['numerator_definition'], $row['denominator_definition'], $row['formula_text'], $row['data_source'], $row['definition'], $row['target_reference'],
        ], ',', '"', '');
    }
    foreach ($extra as $line) {
        fputcsv($out, $line, ',', '"', '');
    }
    fclose($out);

    return $path;
}

it('memuat master 75 indikator Bu Arum, 41 unit pengelola, indikator aktif, dan sumber data aplikasi', function () {
    inWorkspace($this->ws, function () {
        expect(SimQualityIndicator::query()->count())->toBe(75)
            ->and(SimQualityUnit::query()->count())->toBe(41)
            ->and(SimQualityIndicator::query()->where('is_active', true)->count())->toBe(count(RsuQualityData::ACTIVE))
            ->and(SimQualityIndicator::query()->where('category', 'inm')->count())->toBe(13)
            ->and(SimQualityIndicator::query()->whereNotNull('auto_source')->count())->toBe(13); // termasuk MUT-01 & MUT-02 (langkah 27-4)

        $inm06 = SimQualityIndicator::query()->where('code', 'INM-06')->first();
        expect($inm06->target_operator)->toBe(TargetOperator::AtMost)
            ->and($inm06->targetText())->toBe('≤ 5%')
            ->and($inm06->unit->serviceUnit?->code)->toBe('OK');

        $inm13 = SimQualityIndicator::query()->where('code', 'INM-13')->first();
        expect($inm13->factor)->toBe(25)
            ->and($inm13->period_type)->toBe(QualityPeriodType::Semester)
            ->and($inm13->targetText())->toBe('≥ 76,61 indeks (0–100)');

        // Indikator yang unitnya tidak ada di RSU (mis. hemodialisis) tetap dimuat, tetapi nonaktif.
        expect(SimQualityIndicator::query()->where('code', 'HD-01')->value('is_active'))->toBeFalse()
            ->and(SimServiceUnit::query()->where('code', 'OK')->value('type')?->value)->toBe('operating_room');
    });

    // Riwayat tervalidasi 5 bulan + draf Januari 2027; INM-13 Semester II 2026 tervalidasi 78,2.
    expect(qiMeasurement($this->ws, 'INM-07', null, '2026-12-01')->status)->toBe(MeasurementStatus::Validated)
        ->and(qiMeasurement($this->ws, 'INM-07', null, '2027-01-01')->status)->toBe(MeasurementStatus::Draft)
        ->and(qiMeasurement($this->ws, 'INM-01', 'Instalasi Gawat Darurat (IGD)', '2027-01-01'))->toBeNull()
        ->and(qiMeasurement($this->ws, 'REG-01', null, '2027-01-01'))->toBeNull();

    $kepuasan = qiMeasurement($this->ws, 'INM-13', null, '2026-07-01');
    expect(round((float) $kepuasan->result, 2))->toBe(78.2)
        ->and($kepuasan->outcome)->toBe(MeasurementOutcome::Achieved);
});

it('menghitung capaian menurut operator, faktor indeks, dan aturan penyebut nol', function () {
    $atLeast = Achievement::compute(31, 38, true, TargetOperator::AtLeast, 85, 100);
    expect(round($atLeast->result, 2))->toBe(81.58)->and($atLeast->outcome)->toBe(MeasurementOutcome::NotAchieved);

    // Batas atas: 6% terhadap target ≤ 5% = tidak tercapai (jebakan INM-06).
    expect(Achievement::compute(3, 50, true, TargetOperator::AtMost, 5, 100)->outcome)->toBe(MeasurementOutcome::NotAchieved)
        ->and(Achievement::compute(2, 50, true, TargetOperator::AtMost, 5, 100)->outcome)->toBe(MeasurementOutcome::Achieved);

    // Indeks kepuasan: (3.128 ÷ 1.000) × 25 = 78,2 ≥ 76,61.
    $index = Achievement::compute(3128, 1000, true, TargetOperator::AtLeast, 76.61, 25);
    expect(round($index->result, 2))->toBe(78.2)->and($index->outcome)->toBe(MeasurementOutcome::Achieved);

    // Penyebut nol: data lengkap = Tidak Berlaku, belum lengkap = Belum Ada Data; bukan 0%.
    expect(Achievement::compute(0, 0, true, TargetOperator::AtLeast, 100, 100)->outcome)->toBe(MeasurementOutcome::NotApplicable)
        ->and(Achievement::compute(0, 0, false, TargetOperator::AtLeast, 100, 100)->outcome)->toBe(MeasurementOutcome::NoData)
        ->and(Achievement::compute(null, null, false, TargetOperator::AtLeast, 100, 100)->result)->toBeNull();
});

it('membiarkan Kepala Unit mengisi pengukuran manual dan menolak isian yang tidak masuk akal', function () {
    $inm01 = qiIndicator($this->ws, 'INM-01');
    $igd = qiUnit($this->ws, 'Instalasi Gawat Darurat (IGD)');

    $measurement = asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle($inm01, [
        'sim_quality_unit_id' => $igd->id, 'period_start' => '2027-01-20', 'numerator' => 31, 'denominator' => 38,
    ]));

    expect($measurement->period_start->toDateString())->toBe('2027-01-01')
        ->and($measurement->period_end->toDateString())->toBe('2027-01-31')
        ->and($measurement->source)->toBe(MeasurementSource::Manual)
        ->and(round((float) $measurement->result, 2))->toBe(81.58)
        ->and($measurement->outcome)->toBe(MeasurementOutcome::NotAchieved)
        ->and($measurement->entered_sim_role)->toBe('unit_head');

    // Mengisi ulang unit + periode yang sama memperbarui baris yang sama (tanpa duplikasi rekap).
    asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle($inm01, [
        'sim_quality_unit_id' => $igd->id, 'period_start' => '2027-01-01', 'numerator' => 32, 'denominator' => 38,
    ]));
    expect(inWorkspace($this->ws, fn () => SimQualityMeasurement::query()->where('sim_quality_indicator_id', $inm01->id)->where('sim_quality_unit_id', $igd->id)->whereDate('period_start', '2027-01-01')->count()))->toBe(1);

    $record = fn (string $code, array $data) => asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle(qiIndicator($this->ws, $code), $data));

    expect(fn () => $record('INM-07', ['period_start' => '2027-01-01', 'numerator' => 61, 'denominator' => 60]))->toThrow(BusinessRuleException::class, 'tidak boleh lebih besar')
        ->and(fn () => $record('INM-07', ['period_start' => '2027-01-01', 'numerator' => 50]))->toThrow(BusinessRuleException::class, 'Isi pembilang dan penyebut')
        ->and(fn () => $record('INM-07', ['period_start' => '2027-03-01', 'numerator' => 1, 'denominator' => 2]))->toThrow(BusinessRuleException::class, 'belum dimulai')
        ->and(fn () => $record('INM-07', ['period_start' => '2026-12-01', 'numerator' => 1, 'denominator' => 2]))->toThrow(BusinessRuleException::class, 'sudah divalidasi')
        ->and(fn () => $record('REG-01', ['period_start' => '2027-01-01', 'numerator' => 1, 'denominator' => 2]))->toThrow(BusinessRuleException::class, 'data aplikasi')
        ->and(fn () => $record('HD-01', ['period_start' => '2027-01-01', 'numerator' => 1, 'denominator' => 2]))->toThrow(BusinessRuleException::class, 'tidak aktif');

    // Indeks: capaian tidak boleh lebih dari 100.
    expect(fn () => $record('INM-13', ['period_start' => '2027-01-01', 'numerator' => 5000, 'denominator' => 1000]))->toThrow(BusinessRuleException::class, 'tidak boleh lebih dari 100');

    // Peran tanpa izin ditolak.
    expect(fn () => asSimRole($this->ws, SimRole::Auditor, fn () => app(RecordQualityMeasurement::class)->handle($inm01, ['period_start' => '2027-01-01', 'numerator' => 1, 'denominator' => 2])))
        ->toThrow(AuthorizationException::class);
});

it('memvalidasi pengukuran oleh Tim Mutu, termasuk jebakan batas atas dan penyebut nol', function () {
    // INM-06 6% terhadap target ≤ 5%: tervalidasi dengan status tidak tercapai.
    $inm06 = qiValidate($this->ws, qiMeasurement($this->ws, 'INM-06', null, '2027-01-01'));
    expect($inm06->status)->toBe(MeasurementStatus::Validated)
        ->and($inm06->outcome)->toBe(MeasurementOutcome::NotAchieved)
        ->and(round((float) $inm06->result, 2))->toBe(6.0)
        ->and($inm06->validator_sim_role)->toBe('quality_team');

    // INM-08: penyebut 0 tetapi belum ditandai lengkap → Belum Ada Data, tidak bisa divalidasi.
    $inm08 = qiMeasurement($this->ws, 'INM-08', null, '2027-01-01');
    expect($inm08->outcome)->toBe(MeasurementOutcome::NoData)
        ->and(fn () => qiValidate($this->ws, $inm08))->toThrow(BusinessRuleException::class, 'Belum Ada Data');

    asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle(qiIndicator($this->ws, 'INM-08'), [
        'period_start' => '2027-01-01', 'numerator' => 0, 'denominator' => 0, 'data_complete' => true,
    ]));
    $inm08 = qiValidate($this->ws, qiMeasurement($this->ws, 'INM-08', null, '2027-01-01'));
    expect($inm08->outcome)->toBe(MeasurementOutcome::NotApplicable)->and($inm08->result)->toBeNull();

    // Kepala Unit tidak berhak memvalidasi; periode berjalan belum bisa divalidasi.
    expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(ValidateQualityMeasurement::class)->handle(qiMeasurement($this->ws, 'INM-07', null, '2027-01-01'))))
        ->toThrow(AuthorizationException::class);

    $current = asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle(qiIndicator($this->ws, 'INM-07'), [
        'period_start' => '2027-02-01', 'numerator' => 20, 'denominator' => 25,
    ]));
    expect(fn () => qiValidate($this->ws, $current))->toThrow(BusinessRuleException::class, 'belum selesai');

    // Buka validasi wajib beralasan; draf bisa dihapus, yang tervalidasi tidak.
    expect(fn () => asSimRole($this->ws, SimRole::QualityTeam, fn () => app(UnvalidateQualityMeasurement::class)->handle($inm06, '')))->toThrow(BusinessRuleException::class);
    $reopened = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(UnvalidateQualityMeasurement::class)->handle($inm06, 'Penyebut perlu dicek ulang dengan jadwal operasi.'));
    expect($reopened->status)->toBe(MeasurementStatus::Draft)->and($reopened->unvalidated_reason)->toContain('jadwal operasi');

    expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(DeleteQualityMeasurement::class)->handle(qiMeasurement($this->ws, 'INM-07', null, '2026-12-01'))))
        ->toThrow(BusinessRuleException::class, 'Hanya draf');
    asSimRole($this->ws, SimRole::UnitHead, fn () => app(DeleteQualityMeasurement::class)->handle($current));
    expect(qiMeasurement($this->ws, 'INM-07', null, '2027-02-01'))->toBeNull();
});

it('mengambil indikator otomatis dari data aplikasi, dapat ditelusuri, dan menolak validasi bila data berubah', function () {
    $reg01 = qiIndicator($this->ws, 'REG-01');
    $fetch = fn (string $period) => asSimRole($this->ws, SimRole::QualityTeam, fn () => app(FetchAutoMeasurement::class)->handle($reg01, $period));

    // Kunjungan baru bulan berjalan langsung masuk penyebut, dan bisa ditelusuri dari nomor kunjungannya.
    $visit = registerAndStart($this->ws, 'SIM-000001');
    $current = $fetch('2027-02-01');
    expect($current->source)->toBe(MeasurementSource::Auto)
        ->and($current->source_refs['denominator'])->toContain($visit->visit_number)
        ->and((int) $current->denominator)->toBe(count($current->source_refs['denominator']))
        ->and((int) $current->numerator)->toBe(count($current->source_refs['numerator']))
        ->and($current->source_refs['label'])->toBe('No. kunjungan')
        ->and(fn () => qiValidate($this->ws, $current))->toThrow(BusinessRuleException::class, 'belum selesai');

    // Bulan lalu (kunjungan riwayat paket): diambil lalu data pasien diubah → validasi ditolak.
    $january = $fetch('2027-01-01');
    expect((int) $january->denominator)->toBeGreaterThan(0)
        ->and((int) $january->numerator)->toBeGreaterThan(0);

    inWorkspace($this->ws, function () use ($january) {
        SimVisit::query()->where('visit_number', $january->source_refs['numerator'][0])->firstOrFail()->patient->update(['phone' => null]);
    });
    expect(fn () => qiValidate($this->ws, $january))->toThrow(BusinessRuleException::class, 'Data aplikasi berubah');

    $january = $fetch('2027-01-01');
    expect(qiValidate($this->ws, $january)->status)->toBe(MeasurementStatus::Validated);

    // Semua sumber otomatis bisa dihitung tanpa galat (bulan berjalan; REG-01 Januari sudah divalidasi).
    foreach (array_keys(RsuQualityData::AUTO_SOURCES) as $code) {
        $measurement = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(FetchAutoMeasurement::class)->handle(qiIndicator($this->ws, $code), '2027-02-01'));
        expect($measurement->data_complete)->toBeTrue()
            ->and((float) $measurement->numerator)->toBeLessThanOrEqual((float) $measurement->denominator);
    }
});

it('merekap indikator lintas unit sebagai ΣA ÷ ΣB dan menandai tren di Dashboard Mutu', function () {
    $igd = qiUnit($this->ws, 'Instalasi Gawat Darurat (IGD)');
    asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle(qiIndicator($this->ws, 'INM-01'), [
        'sim_quality_unit_id' => $igd->id, 'period_start' => '2027-01-01', 'numerator' => 31, 'denominator' => 38,
    ]));

    $before = inWorkspace($this->ws, fn () => app(QualityDashboard::class)->indicators()->first(fn ($s) => $s->indicator->code === 'INM-01'));
    expect($before->period->label())->toBe('Januari 2027')
        ->and($before->rekap->achievement->outcome)->toBe(MeasurementOutcome::NoData)
        ->and($before->draftCount())->toBe(3)
        ->and($before->lastMeasured()['period']->label())->toBe('Desember 2026')
        ->and($before->isDeclining())->toBeTrue(); // riwayat tervalidasi sudah turun terus

    foreach (['Instalasi Gawat Darurat (IGD)', 'Rawat Inap', 'Rawat Jalan'] as $unit) {
        qiValidate($this->ws, qiMeasurement($this->ws, 'INM-01', $unit, '2027-01-01'));
    }

    $status = inWorkspace($this->ws, fn () => app(QualityDashboard::class)->indicators()->first(fn ($s) => $s->indicator->code === 'INM-01'));
    expect($status->rekap->numerator)->toBe(106.0)
        ->and($status->rekap->denominator)->toBe(126.0)
        ->and(round($status->rekap->achievement->result, 2))->toBe(84.13)
        ->and($status->rekap->achievement->outcome)->toBe(MeasurementOutcome::NotAchieved)
        ->and($status->rekap->validatedUnits)->toBe(3)
        ->and($status->trend)->toHaveCount(6)
        ->and($status->isDeclining())->toBeTrue();

    // Semester: periode terakhir = Semester II 2026.
    $kepuasan = inWorkspace($this->ws, fn () => app(QualityDashboard::class)->indicators()->first(fn ($s) => $s->indicator->code === 'INM-13'));
    expect($kepuasan->period->label())->toBe('Semester II 2026')
        ->and($kepuasan->rekap->achievement->outcome)->toBe(MeasurementOutcome::Achieved);

    // Indikator nonaktif tidak tampil di dasbor.
    $codes = inWorkspace($this->ws, fn () => app(QualityDashboard::class)->indicators()->map(fn ($s) => $s->indicator->code)->all());
    expect($codes)->toHaveCount(count(RsuQualityData::ACTIVE))->not->toContain('HD-01');
    expect(QualityDashboard::tally(inWorkspace($this->ws, fn () => app(QualityDashboard::class)->indicators())))->toHaveKeys(['achieved', 'not_achieved', 'not_applicable', 'no_data']);
});

it('mengimpor master format Bu Arum: kode baru, unit tambahan, operator batas atas, dan indeks', function () {
    $path = qiMasterCsv(
        [['UJI-01', 'Unit Uji Coba', 'Indikator uji batas atas', 'Internal simulasi', '≤', '2.5', '%', 'Bulanan', 'Kejadian', 'Total', '(A ÷ B) × 100', 'Register uji', 'Definisi uji', 'Usulan target praktikum']],
        fn (array $row) => $row['code'] === 'INM-01' ? [...$row, 'target_value' => 90] : $row,
    );

    $import = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(ImportQualityMaster::class)->handle($path, 'csv', 'Master_Indikator_Mutu_RS_per_Unit.csv'));

    expect($import)->toBeInstanceOf(SimQualityImport::class)
        ->and($import->row_count)->toBe(76)
        ->and($import->added_count)->toBe(1)
        ->and($import->updated_count)->toBe(1)
        ->and($import->unchanged_count)->toBe(74)
        ->and($import->added_units)->toBe(['Unit Uji Coba']);

    $new = qiIndicator($this->ws, 'UJI-01');
    expect($new->target_operator)->toBe(TargetOperator::AtMost)
        ->and((float) $new->target_value)->toBe(2.5)
        ->and($new->is_active)->toBeTrue()
        ->and($new->category)->toBe(QualityCategory::Internal)
        ->and($new->unit->name)->toBe('Unit Uji Coba');

    // Target diperbarui; status aktif & sumber data aplikasi tetap; riwayat tervalidasi tetap memakai target lama.
    expect((float) qiIndicator($this->ws, 'INM-01')->target_value)->toBe(90.0)
        ->and(qiIndicator($this->ws, 'HD-01')->is_active)->toBeFalse()
        ->and(qiIndicator($this->ws, 'REG-01')->auto_source)->toBe('registration_complete')
        ->and((float) qiMeasurement($this->ws, 'INM-01', 'Rawat Inap', '2026-12-01')->target_value)->toBe(85.0);
});

it('menolak seluruh impor master bila ada baris salah (semua-atau-tidak)', function () {
    $path = qiMasterCsv([
        ['UJI-02', 'Unit Uji', 'Operator salah', 'INM', '>', '80', '%', 'Bulanan', 'A', 'B', '(A ÷ B) × 100', '', '', ''],
        ['INM-01', 'PPI', 'Kode ganda', 'INM', '≥', '85', '%', 'Bulanan', 'A', 'B', '(A ÷ B) × 100', '', '', ''],
        ['UJI-03', 'Unit Uji', 'Indeks dengan rumus persen', 'Internal simulasi', '≥', '70', 'indeks (0–100)', 'Semesteran', 'A', 'B', '(A ÷ B) × 100', '', '', ''],
        ['INM-13', 'Pengaduan dan Pengalaman Pasien', 'Kepuasan pasien', 'INM', '≥', '76.61', '%', 'Bulanan', 'A', 'B', '(A ÷ B) × 100', '', '', ''],
    ]);

    try {
        asSimRole($this->ws, SimRole::QualityTeam, fn () => app(ImportQualityMaster::class)->handle($path, 'csv', 'salah.csv'));
        $this->fail('Impor seharusnya ditolak.');
    } catch (QualityImportFailed $e) {
        $messages = collect($e->errors)->pluck('message')->implode(' | ');
        expect($e->errors)->not->toBeEmpty()
            ->and($messages)->toContain('Operator target harus')
            ->and($messages)->toContain('Kode INM-01 ganda')
            ->and($messages)->toContain('Satuan indeks memakai rumus')
            ->and(collect($e->errors)->pluck('row')->all())->toContain(77, 78, 79);
    }

    inWorkspace($this->ws, fn () => expect(SimQualityIndicator::query()->count())->toBe(75)
        ->and(SimQualityImport::query()->count())->toBe(0)
        ->and(SimQualityUnit::query()->where('name', 'Unit Uji')->exists())->toBeFalse());

    // Auditor tidak berhak mengimpor.
    expect(fn () => asSimRole($this->ws, SimRole::Auditor, fn () => app(ImportQualityMaster::class)->handle(qiMasterCsv(), 'csv', 'x.csv')))->toThrow(AuthorizationException::class);
});

it('membiarkan Tim Mutu mengubah kamus, mengaktifkan indikator, dan menulis catatan analisis tren', function () {
    $inm01 = qiIndicator($this->ws, 'INM-01');
    $data = [
        'sim_quality_unit_id' => $inm01->sim_quality_unit_id, 'name' => $inm01->name, 'category' => 'INM', 'operator' => '≥', 'target' => '88',
        'unit_label' => '%', 'period' => 'Bulanan', 'numerator' => $inm01->numerator_definition, 'denominator' => $inm01->denominator_definition,
        'formula' => $inm01->formula_text, 'pic_employee_id' => null, 'is_active' => true,
    ];

    $saved = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(SaveQualityIndicator::class)->handle($data, $inm01));
    expect((float) $saved->target_value)->toBe(88.0)->and($saved->code)->toBe('INM-01');

    // Periode tidak bisa diubah setelah ada pengukuran; kode baru yang sudah dipakai ditolak.
    expect(fn () => asSimRole($this->ws, SimRole::QualityTeam, fn () => app(SaveQualityIndicator::class)->handle([...$data, 'period' => 'Semesteran'], $inm01)))->toThrow(BusinessRuleException::class, 'periode dan rumus')
        ->and(fn () => asSimRole($this->ws, SimRole::QualityTeam, fn () => app(SaveQualityIndicator::class)->handle([...$data, 'code' => 'INM-02'])))->toThrow(BusinessRuleException::class, 'sudah dipakai');

    $hd = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(SetQualityIndicatorActive::class)->handle(qiIndicator($this->ws, 'HD-01'), true));
    expect($hd->is_active)->toBeTrue();

    $note = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(SaveQualityTrendNote::class)->handle($inm01, '2027-01-10', 'IGD turun tiga bulan berturut-turut; perlu tindak lanjut PPI.'));
    expect($note->period_start->toDateString())->toBe('2027-01-01');
    asSimRole($this->ws, SimRole::QualityTeam, fn () => app(SaveQualityTrendNote::class)->handle($inm01, '2027-01-01', ''));
    expect(inWorkspace($this->ws, fn () => SimQualityTrendNote::query()->count()))->toBe(0);
});

it('menghitung periode bulanan & semesteran dan tidak membuka menu mutu di ruang Puskesmas', function () {
    $semester = QualityPeriod::containing(QualityPeriodType::Semester, now());
    expect($semester->label())->toBe('Semester I 2027')
        ->and($semester->end->toDateString())->toBe('2027-06-30')
        ->and($semester->previous()->label())->toBe('Semester II 2026')
        ->and(QualityPeriod::containing(QualityPeriodType::Monthly, now())->previous()->label())->toBe('Januari 2027')
        ->and(QualityPeriod::containing(QualityPeriodType::Monthly, now())->previous()->isFinished())->toBeTrue();

    $puskesmas = puskesmasWorkspace('P');
    expect(inWorkspace($puskesmas, fn () => SimQualityIndicator::query()->count()))->toBe(0);
});
