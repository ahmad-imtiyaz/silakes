<?php

use App\Actions\Simulation\Imports\CorrectImportRow;
use App\Actions\Simulation\Imports\ExcludeImportRow;
use App\Actions\Simulation\Imports\FinalizeImport;
use App\Actions\Simulation\Imports\UploadImport;
use App\Actions\Simulation\Reports\FinalizeReport;
use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ImportTemplate;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Grading\AnswerKey;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Imports\ImportDateTime;
use App\Simulation\Imports\ImportFileWriter;
use App\Simulation\Imports\PracticeFiles;
use App\Simulation\Reports\ImportDataExporter;
use App\Simulation\Reports\ImportStats;
use App\Simulation\Reports\OperationalStats;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\Reports\ReportFilters;
use Database\Seeders\ReferenceCodeSeeder;

/**
 * Uji U-03 langkah 13-4: data impor final sebagai sumber data rekap, laporan, dan ekspor
 * (docs/erd/09-u03-impor-validasi.md, pilihan A).
 */
beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
});

/** Unggah berkas latihan sebagai Operator Data (tanpa koreksi). */
function sourceUpload(SimWorkspace $workspace, string $file = PracticeFiles::BASIC): SimImport
{
    [$start, $end] = PracticeFiles::period($workspace);
    $path = ImportFileWriter::toFile('csv', ImportTemplate::Visits->definition(), PracticeFiles::rows($file, $start));

    try {
        return asSimRole($workspace, SimRole::DataOperator, fn () => app(UploadImport::class)->handle(
            ImportTemplate::Visits, $start, $end, $path, 'csv', PracticeFiles::fileName($file, $start).'.csv',
        ));
    } finally {
        @unlink($path);
    }
}

/** Unggah, koreksi sesuai kunci jawaban, lalu finalisasi oleh Analis. */
function finalPracticeImport(SimWorkspace $workspace, string $file = PracticeFiles::BASIC): SimImport
{
    $import = sourceUpload($workspace, $file);
    [$start] = PracticeFiles::period($workspace);

    asSimRole($workspace, SimRole::DataOperator, function () use ($import, $file, $start) {
        foreach (PracticeFiles::answerKey($file, $start) as $answer) {
            $row = SimImportRow::query()->where('sim_import_id', $import->id)->where('row_number', $answer['row'])->firstOrFail();
            $answer['action'] === 'exclude'
                ? app(ExcludeImportRow::class)->handle($row, 'Baris dobel.')
                : app(CorrectImportRow::class)->handle($row, [$answer['column'] => $answer['fix']], 'Disesuaikan dengan data sumber.');
        }
    });

    return asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($import));
}

function importFilters(SimWorkspace $workspace, SimImport $import, ?int $unitId = null, ?int $payerId = null): ReportFilters
{
    [$start, $end] = PracticeFiles::period($workspace);

    return new ReportFilters($start, $end, $unitId, $payerId, $import->id);
}

/**
 * Baris yang benar menurut berkas latihan (oracle independen dari ImportStats).
 *
 * @return list<array<string, string>>
 */
function expectedImportRows(SimWorkspace $workspace, string $file = PracticeFiles::BASIC): array
{
    [$start] = PracticeFiles::period($workspace);

    return PracticeFiles::expectedRows($file, $start);
}

test('uji penerimaan U-03: total rekap = total laporan final = jumlah baris ekspor data', function () {
    $workspace = seededWorkspace();
    $import = finalPracticeImport($workspace);
    $filters = importFilters($workspace, $import);

    $recap = asSimRole($workspace, SimRole::Analyst, fn () => app(ReportBuilder::class)->build(ReportType::Visits, $filters));
    expect($recap->total['total'])->toBe(20)
        ->and($recap->notes[0])->toContain('IMP-0001')->toContain('Diterima dan Dikoreksi');

    $report = asSimRole($workspace, SimRole::Analyst, function () use ($filters) {
        $draft = app(SaveReport::class)->handle(ReportType::Visits, $filters, 'Kunjungan bulan lalu (impor)');

        return app(FinalizeReport::class)->handle($draft);
    });

    $exportLines = inWorkspace($workspace, fn () => ImportDataExporter::lines(new ImportStats($filters)));
    $dataLines = array_filter($exportLines, fn (array $line) => isset($line[0]) && is_int($line[0]));

    expect($report->status)->toBe(ReportStatus::Final)
        ->and($report->filters['source'])->toBe($import->id)
        ->and(inWorkspace($workspace, fn () => $report->table()->total['total']))->toBe(20)
        ->and(inWorkspace($workspace, fn () => $report->filterLabels()['source']))->toContain('IMP-0001')
        ->and($dataLines)->toHaveCount(20)
        ->and($exportLines[0])->toBe([RsuSehatBersamaDataset::LABEL])
        ->and(end($exportLines))->toBe([RsuSehatBersamaDataset::LABEL]);

    // Saringan unit & penjamin yang sama: rekap = ekspor = hitungan dari berkas latihan.
    foreach ([['POLI-UMUM', null], [null, 'JKN'], ['POLI-PD', 'UMUM']] as [$unitCode, $payerCode]) {
        $unitId = $unitCode !== null ? inWorkspace($workspace, fn () => simUnit($unitCode)->id) : null;
        $payerId = $payerCode !== null ? inWorkspace($workspace, fn () => simPayer($payerCode)->id) : null;
        $narrow = importFilters($workspace, $import, $unitId, $payerId);

        $expected = count(array_filter(expectedImportRows($workspace), fn (array $r) => ($unitCode === null || $r['kode_unit'] === $unitCode) && ($payerCode === null || $r['kode_penjamin'] === $payerCode)));
        $total = asSimRole($workspace, SimRole::Analyst, fn () => app(ReportBuilder::class)->build(ReportType::Visits, $narrow)->total['total']);
        $rows = inWorkspace($workspace, fn () => (new ImportStats($narrow))->rows()->count());

        expect($expected)->toBeGreaterThan(0)
            ->and($total)->toBe($expected)
            ->and($rows)->toBe($expected);
    }
});

test('rekap impor menghitung waktu tunggu, diagnosis, dan jenis kelamin dari baris yang dipakai', function () {
    $workspace = seededWorkspace();
    $import = finalPracticeImport($workspace, PracticeFiles::COMPLETE);
    $filters = importFilters($workspace, $import);
    $expected = expectedImportRows($workspace, PracticeFiles::COMPLETE);

    // Baris dobel yang dibuang tidak dihitung: 30 baris - 1 dibuang = 29.
    $summary = inWorkspace($workspace, fn () => (new ImportStats($filters))->visitSummary());
    expect($summary['total'])->toBe(29)->toBe(count($expected))
        ->and(array_sum(array_column($summary['by_unit'], 'total')))->toBe(29)
        ->and(array_sum(array_column($summary['by_sex'], 'total')))->toBe(29)
        ->and(collect($summary['by_sex'])->pluck('label')->all())->not->toContain('Tidak diketahui')
        ->and($summary['patients'])->toBe(count(array_unique(array_column($expected, 'no_rm'))));

    $waits = [];
    foreach ($expected as $row) {
        if ($row['waktu_dilayani'] !== '') {
            $waits[] = intdiv(ImportDateTime::parse($row['waktu_dilayani'])->getTimestamp() - ImportDateTime::parse($row['waktu_daftar'])->getTimestamp(), 60);
        }
    }
    $wait = asSimRole($workspace, SimRole::Analyst, fn () => app(ReportBuilder::class)->build(ReportType::WaitTime, $filters));
    expect($wait->total['count'])->toBe(count($waits))
        ->and($wait->total['median'])->toEqual(OperationalStats::describe($waits)['median']);

    $codes = array_count_values(array_column($expected, 'kode_diagnosis'));
    arsort($codes);
    $top = asSimRole($workspace, SimRole::Analyst, fn () => app(ReportBuilder::class)->build(ReportType::TopDiagnoses, $filters));
    expect($top->rows[0]['code'])->toBe(array_key_first($codes))
        ->and($top->rows[0]['total'])->toBe(reset($codes))
        ->and($top->total['total'])->toBe(29);
});

test('impor yang belum final tidak bisa menjadi sumber data', function () {
    $workspace = seededWorkspace();
    $import = sourceUpload($workspace);
    $filters = importFilters($workspace, $import);

    expect(inWorkspace($workspace, fn () => (new ImportStats($filters))->import()))->toBeNull()
        ->and(inWorkspace($workspace, fn () => (new ImportStats($filters))->rows()))->toHaveCount(0)
        ->and(inWorkspace($workspace, fn () => $filters->sourceLabel()))->toContain('belum final');

    expect(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(SaveReport::class)->handle(ReportType::Visits, $filters, 'Coba')))
        ->toThrow(BusinessRuleException::class, 'sudah final');
});

test('impor dari kelompok lain tidak bisa dipakai sebagai sumber data', function () {
    $other = seededWorkspace('B');
    $import = finalPracticeImport($other);
    $workspace = seededWorkspace('C');

    $filters = importFilters($workspace, $import);
    expect(inWorkspace($workspace, fn () => (new ImportStats($filters))->rows()))->toHaveCount(0);
    expect(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(SaveReport::class)->handle(ReportType::Visits, $filters, 'Coba')))
        ->toThrow(BusinessRuleException::class);
});

test('rekap tempat tidur, pendapatan, dan kelengkapan RME tidak bisa dihitung dari data impor', function () {
    $workspace = seededWorkspace();
    $import = finalPracticeImport($workspace);
    $filters = importFilters($workspace, $import);

    foreach ([ReportType::BedIndicators, ReportType::Revenue, ReportType::RecordCompleteness] as $type) {
        expect($type->supportsImport())->toBeFalse();
        expect(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(ReportBuilder::class)->build($type, $filters)))
            ->toThrow(BusinessRuleException::class, 'tidak memuat');
        expect(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(SaveReport::class)->handle($type, $filters, 'Coba')))
            ->toThrow(BusinessRuleException::class, 'tidak memuat');
    }

    expect(ReportType::Visits->supportsImport())->toBeTrue()
        ->and(ReportType::WaitTime->supportsImport())->toBeTrue()
        ->and(ReportType::TopDiagnoses->supportsImport())->toBeTrue();
});

test('rekap dari transaksi aplikasi tidak berubah dan laporan lama dianggap dari transaksi aplikasi', function () {
    $workspace = seededWorkspace();
    finalPracticeImport($workspace);
    [$start, $end] = PracticeFiles::period($workspace);
    $appFilters = new ReportFilters($start, $end);

    $table = asSimRole($workspace, SimRole::Analyst, fn () => app(ReportBuilder::class)->build(ReportType::Visits, $appFilters));
    expect(collect($table->notes)->implode(' '))->not->toContain('Sumber data: impor')
        ->and(inWorkspace($workspace, fn () => $appFilters->labels()['source']))->toBe(ReportFilters::SOURCE_APP);

    // Laporan final yang dibuat sebelum ada pilihan sumber data (snapshot tanpa label sumber).
    $report = asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeReport::class)->handle(app(SaveReport::class)->handle(ReportType::Visits, $appFilters, 'Laporan lama')));
    $snapshot = $report->result_snapshot;
    unset($snapshot['labels']['source']);
    SimReport::query()->withoutGlobalScopes()->whereKey($report->id)->update(['result_snapshot' => json_encode($snapshot)]);

    expect(inWorkspace($workspace, fn () => SimReport::query()->findOrFail($report->id)->filterLabels()['source']))->toBe(ReportFilters::SOURCE_APP);
});

test('kunci jawaban dosen: hasil yang diharapkan cocok dengan berkas latihan', function () {
    $expected = RsuSehatBersamaDataset::expectedResults()['U-03']['practice_imports'];
    $start = now()->subMonthNoOverflow()->startOfMonth()->toImmutable();

    foreach ($expected as $file => $counts) {
        $rows = PracticeFiles::rows($file, $start);
        $key = PracticeFiles::answerKey($file, $start);
        $excluded = count(array_filter($key, fn (array $k) => $k['action'] === 'exclude'));

        expect(count($rows))->toBe($counts['rows'])
            ->and(count($key))->toBe($counts['rejected'])
            ->and(count($rows) - count($key))->toBe($counts['accepted'])
            ->and(count($rows) - $excluded)->toBe($counts['usable'])
            ->and(count(PracticeFiles::expectedRows($file, $start)))->toBe($counts['usable']);
    }
});

test('kunci jawaban dosen menelusuri impor latihan dari pemeriksaan awal sampai laporan', function () {
    $workspace = seededWorkspace();
    $statuses = fn () => collect((new AnswerKey($workspace->refresh()))->checks())->where('unit', 'U-03')->pluck('status', 'title')->all();

    expect($statuses())->toBe([
        'Impor berkas Latihan dasar (20 baris)' => 'pending',
        'Impor berkas Latihan lengkap (30 baris)' => 'pending',
    ]);

    // Satu baris dikoreksi dengan isi yang keliru → "Belum sesuai".
    $import = sourceUpload($workspace);
    [$start] = PracticeFiles::period($workspace);
    $code = collect(PracticeFiles::answerKey(PracticeFiles::BASIC, $start))->firstWhere('column', 'kode_diagnosis');
    asSimRole($workspace, SimRole::DataOperator, fn () => app(CorrectImportRow::class)->handle(
        SimImportRow::query()->where('sim_import_id', $import->id)->where('row_number', $code['row'])->firstOrFail(),
        ['kode_diagnosis' => 'A09'],
        'Salah pilih kode.',
    ));

    expect($statuses())->toMatchArray([
        'Pemeriksaan awal Latihan dasar (20 baris)' => 'match',
        'Koreksi Latihan dasar (20 baris)' => 'mismatch',
        'Finalisasi IMP-0001' => 'pending',
        'Laporan dari IMP-0001' => 'pending',
    ]);

    // Impor baru yang dikerjakan benar, difinalisasi, lalu dilaporkan → semua sesuai.
    $good = finalPracticeImport($workspace);
    asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeReport::class)->handle(
        app(SaveReport::class)->handle(ReportType::Visits, importFilters($workspace, $good), 'Kunjungan dari impor'),
    ));

    expect($statuses())->toMatchArray([
        'Pemeriksaan awal Latihan dasar (20 baris)' => 'match',
        'Koreksi Latihan dasar (20 baris)' => 'match',
        "Finalisasi {$good->import_number}" => 'match',
        "Laporan dari {$good->import_number}" => 'match',
        'Impor berkas Latihan lengkap (30 baris)' => 'pending',
    ]);
});
