<?php

use App\Actions\Simulation\Imports\CorrectImportRow;
use App\Actions\Simulation\Imports\DeleteImport;
use App\Actions\Simulation\Imports\ExcludeImportRow;
use App\Actions\Simulation\Imports\FinalizeImport;
use App\Actions\Simulation\Imports\RecheckImport;
use App\Actions\Simulation\Imports\RestoreImportRow;
use App\Actions\Simulation\Imports\UploadImport;
use App\Actions\Simulation\Registration\RegisterPatient;
use App\Enums\ImportErrorKind;
use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Enums\ImportTemplate;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Imports\ImportDateTime;
use App\Simulation\Imports\ImportFileReader;
use App\Simulation\Imports\ImportFileWriter;
use App\Simulation\Imports\PracticeFiles;
use App\Simulation\WorkspaceData;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Activitylog\Models\Activity;

/**
 * Uji U-03 impor, validasi & koreksi (dokumen Bu Arum; rancangan docs/erd/09-u03-impor-validasi.md).
 */
beforeEach(function () {
    // Daftar kode diagnosis latihan (global, bukan per workspace) dipakai untuk memeriksa kode_diagnosis.
    $this->seed(ReferenceCodeSeeder::class);
});

/** Operator Data mengunggah berkas latihan dengan periode yang benar. */
function uploadPractice(SimWorkspace $workspace, string $file, string $format = 'xlsx'): SimImport
{
    [$start, $end] = PracticeFiles::period($workspace);
    $path = ImportFileWriter::toFile($format, ImportTemplate::Visits->definition(), PracticeFiles::rows($file, $start));

    try {
        return asSimRole($workspace, SimRole::DataOperator, fn () => app(UploadImport::class)->handle(
            ImportTemplate::Visits, $start, $end, $path, $format, PracticeFiles::fileName($file, $start).'.'.$format,
        ));
    } finally {
        @unlink($path);
    }
}

/** Unggah berkas CSV buatan sendiri (baris dipisah titik koma). */
function uploadCsv(SimWorkspace $workspace, string $csv): SimImport
{
    [$start, $end] = PracticeFiles::period($workspace);
    $path = tempnam(sys_get_temp_dir(), 'tst').'.csv';
    file_put_contents($path, $csv);

    try {
        return asSimRole($workspace, SimRole::DataOperator, fn () => app(UploadImport::class)->handle(ImportTemplate::Visits, $start, $end, $path, 'csv', 'register.csv'));
    } finally {
        @unlink($path);
    }
}

/** Baris impor menurut nomor baris berkas. */
function importRow(SimImport $import, int $rowNumber): SimImportRow
{
    return SimImportRow::query()->forWorkspace($import->sim_workspace_id)->where('sim_import_id', $import->id)->where('row_number', $rowNumber)->firstOrFail();
}

/** Terapkan kunci jawaban berkas latihan sebagai Operator Data. */
function applyAnswerKey(SimWorkspace $workspace, SimImport $import, string $file): void
{
    [$start] = PracticeFiles::period($workspace);

    asSimRole($workspace, SimRole::DataOperator, function () use ($import, $file, $start) {
        foreach (PracticeFiles::answerKey($file, $start) as $answer) {
            $row = importRow($import, $answer['row']);

            $answer['action'] === 'exclude'
                ? app(ExcludeImportRow::class)->handle($row, 'Baris dobel: salinan baris sebelumnya.')
                : app(CorrectImportRow::class)->handle($row, [$answer['column'] => $answer['fix']], 'Disesuaikan dengan data sumber.');
        }
    });
}

/** Mencoba mengunggah berkas latihan dasar dengan peran tertentu. */
function uploadPracticeAs(SimWorkspace $workspace, SimRole $role): SimImport
{
    [$start, $end] = PracticeFiles::period($workspace);
    $path = ImportFileWriter::toFile('csv', ImportTemplate::Visits->definition(), PracticeFiles::rows(PracticeFiles::BASIC, $start));

    try {
        return asSimRole($workspace, $role, fn () => app(UploadImport::class)->handle(ImportTemplate::Visits, $start, $end, $path, 'csv', 'x.csv'));
    } finally {
        @unlink($path);
    }
}

test('waktu dibaca ketat dalam format Indonesia dan ISO', function () {
    expect(ImportDateTime::parse('05/01/2027 08:40')?->format('Y-m-d H:i'))->toBe('2027-01-05 08:40')
        ->and(ImportDateTime::parse('5/1/2027 8.40')?->format('Y-m-d H:i'))->toBe('2027-01-05 08:40')
        ->and(ImportDateTime::parse('2027-01-05 08:40:30')?->format('Y-m-d H:i:s'))->toBe('2027-01-05 08:40:30')
        ->and(ImportDateTime::parse('30/02/2027 08:00'))->toBeNull()
        ->and(ImportDateTime::parse('05/01/2027 24:10'))->toBeNull()
        ->and(ImportDateTime::parse('2027/01/05 08:40'))->toBeNull()
        ->and(ImportDateTime::parse('05/01/2027'))->toBeNull();
});

test('uji penerimaan U-03: 20 baris, 18 diterima, 2 kesalahan bisa ditelusuri lalu dikoreksi', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::BASIC);

    expect($import->import_number)->toBe('IMP-0001')
        ->and($import->status)->toBe(ImportStatus::Review)
        ->and(inWorkspace($workspace, fn () => $import->statusCounts()))->toMatchArray(['total' => 20, 'accepted' => 18, 'rejected' => 2, 'usable' => 18]);

    // Baris salah ditelusuri lewat nomor baris Excel (data mulai baris 3).
    $rejected = SimImportRow::query()->forWorkspace($workspace)->where('status', ImportRowStatus::Rejected->value)->orderBy('row_number')->get();
    expect($rejected->pluck('row_number')->all())->toBe([9, 15])
        ->and($rejected[0]->errors[0]['kind'])->toBe(ImportErrorKind::OutOfPeriod->value)
        ->and($rejected[0]->errors[0]['column'])->toBe('waktu_daftar')
        ->and($rejected[1]->errors[0]['kind'])->toBe(ImportErrorKind::InvalidCode->value)
        ->and($rejected[1]->errors[0]['message'])->toContain('J069');

    applyAnswerKey($workspace, $import, PracticeFiles::BASIC);

    expect(inWorkspace($workspace, fn () => $import->statusCounts()))->toMatchArray(['accepted' => 18, 'corrected' => 2, 'rejected' => 0, 'usable' => 20]);

    asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($import));

    [$start] = PracticeFiles::period($workspace);
    $used = SimImportRow::query()->forWorkspace($workspace)->whereIn('status', ImportRowStatus::usableValues())->orderBy('row_number')->get();

    expect($import->refresh()->status)->toBe(ImportStatus::Final)
        ->and($used->pluck('data')->all())->toBe(PracticeFiles::expectedRows(PracticeFiles::BASIC, $start));
});

test('berkas latihan lengkap memuat ketujuh jenis kesalahan', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::COMPLETE, 'csv');

    expect(inWorkspace($workspace, fn () => $import->statusCounts()))->toMatchArray(['total' => 30, 'accepted' => 23, 'rejected' => 7]);

    $kinds = SimImportRow::query()->forWorkspace($workspace)->where('status', ImportRowStatus::Rejected->value)->orderBy('row_number')->get()
        ->mapWithKeys(fn (SimImportRow $row) => [$row->row_number => array_column($row->errors ?? [], 'kind')]);

    expect($kinds->all())->toBe([
        6 => [ImportErrorKind::Empty->value],
        10 => [ImportErrorKind::Duplicate->value],
        13 => [ImportErrorKind::InvalidCode->value],
        16 => [ImportErrorKind::InvalidFormat->value],
        20 => [ImportErrorKind::OutOfPeriod->value],
        24 => [ImportErrorKind::DateOrder->value],
        29 => [ImportErrorKind::BrokenRelation->value],
    ]);

    applyAnswerKey($workspace, $import, PracticeFiles::COMPLETE);

    expect(inWorkspace($workspace, fn () => $import->statusCounts()))->toMatchArray(['corrected' => 6, 'excluded' => 1, 'rejected' => 0, 'usable' => 29]);
});

test('koreksi menyimpan isi asli, wajib beralasan, dan tercatat di jejak aktivitas', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::BASIC);
    $row = importRow($import, 15);

    asSimRole($workspace, SimRole::DataOperator, function () use ($row) {
        expect(fn () => app(CorrectImportRow::class)->handle($row, ['kode_diagnosis' => 'J06.9'], '  '))
            ->toThrow(BusinessRuleException::class, 'Alasan koreksi wajib diisi.')
            ->and(fn () => app(CorrectImportRow::class)->handle($row, ['kode_diagnosis' => 'J069'], 'Tidak berubah'))
            ->toThrow(BusinessRuleException::class, 'Tidak ada isi yang berubah.');

        app(CorrectImportRow::class)->handle($row, ['kode_diagnosis' => 'J06.9', 'kolom_lain' => 'diabaikan'], 'Titik kode hilang saat diketik.');
    });

    $row->refresh();
    $log = Activity::query()->where('event', 'import_row_corrected')->sole();

    expect($row->status)->toBe(ImportRowStatus::Corrected)
        ->and($row->original_data['kode_diagnosis'])->toBe('J069')
        ->and($row->data['kode_diagnosis'])->toBe('J06.9')
        ->and($row->data)->not->toHaveKey('kolom_lain')
        ->and($row->correction_note)->toBe('Titik kode hilang saat diketik.')
        ->and($log->properties['reason'])->toBe('Titik kode hilang saat diketik.')
        ->and($log->properties['before'])->toBe(['kode_diagnosis' => 'J069'])
        ->and($log->properties['after'])->toBe(['kode_diagnosis' => 'J06.9'])
        ->and($log->properties['sim_role'])->toBe(SimRole::DataOperator->value);
});

test('baris dobel bisa dibuang dan dikembalikan', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::COMPLETE);
    $duplicate = importRow($import, 10);

    asSimRole($workspace, SimRole::DataOperator, function () use ($duplicate) {
        expect(fn () => app(ExcludeImportRow::class)->handle($duplicate, ''))->toThrow(BusinessRuleException::class);

        app(ExcludeImportRow::class)->handle($duplicate, 'Salinan baris 9.');
        expect($duplicate->refresh()->status)->toBe(ImportRowStatus::Excluded)
            ->and($duplicate->exclusion_note)->toBe('Salinan baris 9.');

        // Baris dibuang tidak bisa dikoreksi sebelum dikembalikan.
        expect(fn () => app(CorrectImportRow::class)->handle($duplicate, ['no_kunjungan' => 'X'], 'Coba'))->toThrow(BusinessRuleException::class);

        app(RestoreImportRow::class)->handle($duplicate);
        expect($duplicate->refresh()->status)->toBe(ImportRowStatus::Rejected)
            ->and($duplicate->exclusion_note)->toBeNull();
    });
});

test('finalisasi hanya oleh Analis dan hanya bila tidak ada baris gagal', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::BASIC);

    expect(fn () => asSimRole($workspace, SimRole::DataOperator, fn () => app(FinalizeImport::class)->handle($import)))
        ->toThrow(AuthorizationException::class, 'Peran Operator Data tidak berhak memverifikasi dan memfinalisasi impor data.')
        ->and(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($import)))
        ->toThrow(BusinessRuleException::class, 'Masih ada 2 baris gagal.')
        ->and(fn () => asSimRole($workspace, SimRole::Analyst, fn () => app(CorrectImportRow::class)->handle(importRow($import, 15), ['kode_diagnosis' => 'J06.9'], 'x')))
        ->toThrow(AuthorizationException::class);

    applyAnswerKey($workspace, $import, PracticeFiles::BASIC);
    asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($import));

    expect($import->refresh()->status)->toBe(ImportStatus::Final)
        ->and(Activity::query()->where('event', 'import_finalized')->where('subject_id', $import->id)->exists())->toBeTrue();
});

test('impor final terkunci: tidak bisa dikoreksi, dibuang, diperiksa ulang, atau dihapus', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::BASIC);
    applyAnswerKey($workspace, $import, PracticeFiles::BASIC);
    asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($import));
    $import->refresh();

    asSimRole($workspace, SimRole::DataOperator, function () use ($import) {
        $row = importRow($import, 3);

        expect(fn () => app(CorrectImportRow::class)->handle($row, ['kode_unit' => 'IGD'], 'Ubah'))->toThrow(BusinessRuleException::class, 'sudah final dan terkunci')
            ->and(fn () => app(ExcludeImportRow::class)->handle($row, 'Buang'))->toThrow(BusinessRuleException::class)
            ->and(fn () => app(RecheckImport::class)->handle($import))->toThrow(BusinessRuleException::class)
            ->and(fn () => app(DeleteImport::class)->handle($import))->toThrow(BusinessRuleException::class);
    });

    expect(SimImport::query()->forWorkspace($workspace)->count())->toBe(1);
});

test('impor yang belum final bisa dihapus beserta barisnya', function () {
    $workspace = seededWorkspace();
    $import = uploadPractice($workspace, PracticeFiles::BASIC);

    asSimRole($workspace, SimRole::DataOperator, fn () => app(DeleteImport::class)->handle($import));

    expect(SimImport::query()->forWorkspace($workspace)->count())->toBe(0)
        ->and(SimImportRow::query()->forWorkspace($workspace)->count())->toBe(0)
        ->and(Activity::query()->where('event', 'import_deleted')->exists())->toBeTrue();
});

test('pengenal yang sudah ada di impor final lain ditandai ganda', function () {
    $workspace = seededWorkspace();
    $first = uploadPractice($workspace, PracticeFiles::BASIC);
    applyAnswerKey($workspace, $first, PracticeFiles::BASIC);
    asSimRole($workspace, SimRole::Analyst, fn () => app(FinalizeImport::class)->handle($first));

    $second = uploadPractice($workspace, PracticeFiles::BASIC);
    $row = importRow($second, 3);

    expect($second->import_number)->toBe('IMP-0002')
        ->and(inWorkspace($workspace, fn () => $second->statusCounts())['rejected'])->toBe(20)
        ->and(array_column($row->errors ?? [], 'kind'))->toBe([ImportErrorKind::Duplicate->value])
        ->and($row->errors[0]['message'])->toContain('sudah ada di impor IMP-0001');
});

test('CSV bertitik koma dengan judul kolom bervariasi dibaca, nomor baris tetap sama dengan berkas', function () {
    $workspace = seededWorkspace();
    [$start] = PracticeFiles::period($workspace);
    $day = $start->setDay(10)->format('d/m/Y');

    $import = uploadCsv($workspace, implode("\n", [
        "\xEF\xBB\xBF".RsuSehatBersamaDataset::LABEL,
        'No. Kunjungan;NO RM;Waktu Daftar;Waktu Dilayani;Kode Unit;Penjamin;Kode ICD',
        "A-1;sim-000001;{$day} 08:00;{$day} 08:20;poli-umum;jkn;j06.9",
        '',
        "A-2;SIM-000002;{$day} 09:00;{$day} 08:50;POLI-UMUM;UMUM;K29.7",
    ]));

    $rows = SimImportRow::query()->forWorkspace($workspace)->orderBy('row_number')->get();

    expect($rows->pluck('row_number')->all())->toBe([3, 5])
        ->and($rows[0]->status)->toBe(ImportRowStatus::Accepted) // huruf kecil tetap dikenali
        ->and($rows[0]->data['nama_pasien'])->toBe('')
        ->and($rows[1]->status)->toBe(ImportRowStatus::Rejected)
        ->and($rows[1]->errors[0]['kind'])->toBe(ImportErrorKind::DateOrder->value)
        ->and($import->original_filename)->toBe('register.csv');
});

test('berkas tanpa kolom wajib atau tanpa data ditolak dengan pesan yang jelas', function () {
    $workspace = seededWorkspace();

    expect(fn () => uploadCsv($workspace, "no_kunjungan;no_rm;waktu_daftar\nA-1;SIM-000001;05/01/2027 08:00"))
        ->toThrow(BusinessRuleException::class, 'Kolom wajib tidak ditemukan di baris judul (baris 1): kode_unit, kode_penjamin, kode_diagnosis');

    $template = ImportFileWriter::toFile('xlsx', ImportTemplate::Visits->definition());
    try {
        expect(fn () => app(ImportFileReader::class)->read($template, 'xlsx', ImportTemplate::Visits->definition()))
            ->toThrow(BusinessRuleException::class, 'Berkas belum berisi data.');
    } finally {
        @unlink($template);
    }

    expect(SimImport::query()->forWorkspace($workspace)->count())->toBe(0);
});

test('sel tanggal Excel diterima seperti teks tanggal', function () {
    $workspace = seededWorkspace();
    [$start, $end] = PracticeFiles::period($workspace);
    $path = tempnam(sys_get_temp_dir(), 'tst').'.xlsx';

    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['no_kunjungan', 'no_rm', 'waktu_daftar', 'waktu_dilayani', 'kode_unit', 'kode_penjamin', 'kode_diagnosis']));
    // Seperti Excel: sel tanggal adalah angka dengan format tanggal.
    $writer->addRow(Row::fromValuesWithStyle(
        ['B-1', 'SIM-000003', $start->setDay(4)->setTime(8, 15)->toDateTimeImmutable(), $start->setDay(4)->setTime(8, 45)->toDateTimeImmutable(), 'POLI-UMUM', 'JKN', 'R50.9'],
        (new Style)->withFormat('dd/mm/yyyy hh:mm'),
    ));
    $writer->close();

    try {
        $import = asSimRole($workspace, SimRole::DataOperator, fn () => app(UploadImport::class)->handle(ImportTemplate::Visits, $start, $end, $path, 'xlsx', 'sel-tanggal.xlsx'));
    } finally {
        @unlink($path);
    }

    $row = importRow($import, 2);
    expect($row->status)->toBe(ImportRowStatus::Accepted)
        ->and($row->data['waktu_daftar'])->toBe($start->setDay(4)->format('d/m/Y').' 08:15');
});

test('periksa ulang meloloskan relasi putus setelah pasiennya didaftarkan', function () {
    $workspace = seededWorkspace();
    [$start] = PracticeFiles::period($workspace);
    $day = $start->setDay(3)->format('d/m/Y');

    $import = uploadCsv($workspace, "no_kunjungan;no_rm;waktu_daftar;kode_unit;kode_penjamin;kode_diagnosis\nC-1;SIM-000021;{$day} 10:00;POLI-UMUM;UMUM;A09");
    expect(importRow($import, 2)->errors[0]['kind'])->toBe(ImportErrorKind::BrokenRelation->value);

    asSimRole($workspace, SimRole::FrontDesk, fn () => app(RegisterPatient::class)->handle(['name' => 'Pasien Susulan', 'birth_date' => '1990-01-01', 'sex' => 'male']));
    asSimRole($workspace, SimRole::DataOperator, fn () => app(RecheckImport::class)->handle($import));

    expect(importRow($import, 2)->status)->toBe(ImportRowStatus::Accepted)
        ->and(Activity::query()->where('event', 'import_rechecked')->exists())->toBeTrue();
});

test('hak akses impor: operator mengimpor, analis memverifikasi, peran lain tidak', function () {
    expect(SimRole::DataOperator->can(SimAbility::ImportData))->toBeTrue()
        ->and(SimRole::DataOperator->can(SimAbility::VerifyImport))->toBeFalse()
        ->and(SimRole::Analyst->can(SimAbility::VerifyImport))->toBeTrue()
        ->and(SimRole::Analyst->can(SimAbility::ImportData))->toBeFalse()
        ->and(SimRole::Executive->can(SimAbility::ImportData))->toBeFalse()
        ->and(SimRole::Executive->can(SimAbility::ViewSourceData))->toBeFalse();

    $workspace = seededWorkspace();
    expect(fn () => uploadPracticeAs($workspace, SimRole::FrontDesk))->toThrow(AuthorizationException::class, 'Peran Petugas Loket tidak berhak mengimpor dan mengoreksi data.');
});

test('impor milik satu kelompok tidak terlihat dan tidak bisa diolah kelompok lain', function () {
    $a = seededWorkspace('A');
    $b = seededWorkspace('B');
    $import = uploadPractice($a, PracticeFiles::BASIC);

    expect(inWorkspace($b, fn () => SimImport::query()->count()))->toBe(0)
        ->and(fn () => asSimRole($b, SimRole::DataOperator, fn () => app(DeleteImport::class)->handle($import)))->toThrow(LogicException::class);
});

test('arsip menyimpan data impor dan reset mengosongkannya', function () {
    $workspace = seededWorkspace();
    uploadPractice($workspace, PracticeFiles::BASIC);

    $snapshot = app(WorkspaceData::class)->snapshot($workspace);
    expect($snapshot['sim_imports'])->toHaveCount(1)
        ->and($snapshot['sim_import_rows'])->toHaveCount(20);

    app(WorkspaceData::class)->wipe($workspace);
    expect(SimImport::query()->forWorkspace($workspace)->count())->toBe(0)
        ->and(SimImportRow::query()->forWorkspace($workspace)->count())->toBe(0);
});

test('berkas latihan tersedia hanya untuk paket yang menyediakannya, periodenya bulan lalu', function () {
    $workspace = seededWorkspace();
    $workspace->forceFill(['seeded_at' => '2027-02-15 09:00:00'])->save();
    [$start, $end] = PracticeFiles::period($workspace->refresh());

    expect(PracticeFiles::available($workspace))->toBeTrue()
        ->and(PracticeFiles::available(createWorkspace('Kosong')))->toBeFalse()
        ->and($start->toDateString())->toBe('2027-01-01')
        ->and($end->toDateString())->toBe('2027-01-31')
        ->and(PracticeFiles::rows(PracticeFiles::BASIC, $start))->toHaveCount(20)
        ->and(PracticeFiles::rows(PracticeFiles::COMPLETE, $start))->toHaveCount(30)
        ->and(PracticeFiles::expectedRows(PracticeFiles::COMPLETE, $start))->toHaveCount(29)
        ->and(PracticeFiles::rows(PracticeFiles::BASIC, $start)[0]['no_kunjungan'])->toBe('RJ-2701-001')
        ->and(collect(PracticeFiles::rows(PracticeFiles::COMPLETE, $start))->pluck('no_rm'))->not->toContain('SIM-000012');
});
