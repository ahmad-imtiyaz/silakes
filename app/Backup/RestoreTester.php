<?php

namespace App\Backup;

use App\Enums\RestoreTestStatus;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Uji pemulihan pada ruang uji: isi cadangan dipulihkan ke basis data SQLite baru yang terpisah dari
 * basis data aplikasi, lalu diperiksa K-1–K-6 (docs/erd/16-cadangan-pemulihan.md). Ruang uji dihapus sesudahnya.
 */
class RestoreTester
{
    public const CONNECTION = 'silakes_restore_test';

    public const LABELS = [
        'K-1' => 'Kecocokan versi basis data',
        'K-2' => 'Keutuhan berkas data',
        'K-3' => 'Jumlah baris per tabel',
        'K-4' => 'Relasi antartabel',
        'K-5' => 'Dokumen',
        'K-6' => 'Ringkasan data praktik',
    ];

    public function __construct(private BackupImporter $importer) {}

    /**
     * @return array{status: RestoreTestStatus, checks: array<string, array{label: string, passed: bool, detail: string, items: list<string>}>, tables: array<string, array{expected: int, restored: int, skipped_columns: list<string>, missing: bool}>, duration_ms: int}
     */
    public function run(string $absolutePath): array
    {
        $started = hrtime(true);
        $archive = BackupArchive::open($absolutePath);
        $disk = Storage::disk(BackupFormat::DISK);
        $base = BackupFormat::TEST_DIRECTORY.'/uji-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6));
        $disk->makeDirectory(BackupFormat::TEST_DIRECTORY);
        $database = $disk->path($base.'.sqlite');
        touch($database);

        $checks = [];
        $tables = [];

        try {
            $connection = $this->connect($database);
            $this->migrate();

            $checks['K-1'] = $this->checkMigrations($archive, $connection);
            $checks['K-2'] = $this->checkChecksums($archive);

            $connection->transaction(function () use ($archive, $connection, &$tables): void {
                $tables = $this->importer->importAll($archive, $connection);
            });

            foreach ($tables as $table => $info) {
                if (! $info['missing']) {
                    $tables[$table]['restored'] = $connection->table($table)->count();
                }
            }

            $checks['K-3'] = $this->checkRows($tables);
            $checks['K-4'] = $this->checkRelations($connection);
            $checks['K-5'] = $this->checkFiles($archive, $disk->path($base.'-dokumen'));
            $checks['K-6'] = $this->checkSummary($archive, $tables);
        } catch (Throwable $e) {
            report($e);
            $message = Str::limit($e->getMessage(), 400);
            $checks['K-1'] ??= $this->check('K-1', false, 'Ruang uji tidak bisa disiapkan: '.$message);
            foreach (array_keys(self::LABELS) as $code) {
                $checks[$code] ??= $this->check($code, false, 'Tidak sempat diperiksa karena pemulihan ke ruang uji berhenti: '.$message);
            }
        } finally {
            DB::purge(self::CONNECTION);
            $archive->close();
            $disk->delete($base.'.sqlite');
            $disk->deleteDirectory($base.'-dokumen');
        }

        ksort($checks);
        $passed = collect($checks)->every(fn (array $check): bool => $check['passed']);

        return [
            'status' => $passed ? RestoreTestStatus::Passed : RestoreTestStatus::Failed,
            'checks' => $checks,
            'tables' => $tables,
            'duration_ms' => (int) round((hrtime(true) - $started) / 1_000_000),
        ];
    }

    private function connect(string $database): Connection
    {
        config(['database.connections.'.self::CONNECTION => [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
            // Data dimasukkan tanpa memperhatikan urutan tabel; relasi diperiksa sesudahnya (K-4).
            'foreign_key_constraints' => false,
            'journal_mode' => 'MEMORY',
            'synchronous' => 'OFF',
        ]]);
        DB::purge(self::CONNECTION);

        return DB::connection(self::CONNECTION);
    }

    private function migrate(): void
    {
        $exit = Artisan::call('migrate', ['--database' => self::CONNECTION, '--force' => true]);

        if ($exit !== 0) {
            throw new RuntimeException('Migrasi ruang uji gagal. '.trim(Artisan::output()));
        }
    }

    /**
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function checkMigrations(BackupArchive $archive, Connection $connection): array
    {
        $known = $connection->table('migrations')->pluck('migration')->map(fn ($name): string => (string) $name)->all();
        $inBackup = $archive->migrations();
        $unknown = array_values(array_diff($inBackup, $known));
        $newer = array_values(array_diff($known, $inBackup));

        if ($inBackup === []) {
            return $this->check('K-1', false, 'Cadangan tidak mencatat versi basis data (daftar migrasi kosong).');
        }

        if ($unknown !== []) {
            return $this->check('K-1', false, count($unknown).' migrasi di cadangan tidak dikenal aplikasi ini. Cadangan berasal dari versi aplikasi yang lain.', $unknown);
        }

        return $this->check('K-1', true, count($inBackup).' migrasi di cadangan dikenal aplikasi.'
            .($newer === [] ? ' Versi basis data sama.' : ' Aplikasi punya '.count($newer).' migrasi yang lebih baru; kolom baru memakai nilai bawaan.'), $newer);
    }

    /**
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function checkChecksums(BackupArchive $archive): array
    {
        $failed = [];

        foreach ($archive->tables() as $table => $info) {
            if ($archive->hash($info['file']) !== $info['sha256']) {
                $failed[] = $table;
            }
        }

        return $failed === []
            ? $this->check('K-2', true, 'Checksum SHA-256 '.count($archive->tables()).' berkas data cocok dengan manifest.')
            : $this->check('K-2', false, count($failed).' berkas data rusak atau hilang (checksum tidak cocok).', $failed);
    }

    /**
     * @param  array<string, array{expected: int, restored: int, skipped_columns: list<string>, missing: bool}>  $tables
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function checkRows(array $tables): array
    {
        $failed = [];
        $notes = [];

        foreach ($tables as $table => $info) {
            if ($info['missing']) {
                $failed[] = "{$table}: tabel tidak ada di aplikasi";
            } elseif ($info['expected'] !== $info['restored']) {
                $failed[] = "{$table}: diharapkan {$info['expected']}, terpulihkan {$info['restored']}";
            }

            if ($info['skipped_columns'] !== []) {
                $notes[] = "{$table}: kolom lama dilewati (".implode(', ', $info['skipped_columns']).')';
            }
        }

        $total = array_sum(array_column($tables, 'expected'));

        return $failed === []
            ? $this->check('K-3', true, count($tables).' tabel, '.number_format($total, 0, ',', '.').' baris terpulihkan semuanya.', $notes)
            : $this->check('K-3', false, count($failed).' tabel jumlah barisnya tidak sama.', [...$failed, ...$notes]);
    }

    /**
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function checkRelations(Connection $connection): array
    {
        $problems = [];

        foreach ($connection->select('PRAGMA foreign_key_check') as $row) {
            $key = $row->table.' → '.$row->parent;
            $problems[$key] = ($problems[$key] ?? 0) + 1;
        }

        if ($problems === []) {
            return $this->check('K-4', true, 'Semua rujukan antartabel menemukan data induknya.');
        }

        $items = [];
        foreach ($problems as $key => $count) {
            $items[] = "{$key}: {$count} baris tanpa data induk";
        }

        return $this->check('K-4', false, array_sum($problems).' baris merujuk data induk yang tidak ada.', $items);
    }

    /**
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function checkFiles(BackupArchive $archive, string $directory): array
    {
        $result = $this->importer->restoreFiles(
            $archive,
            fn (string $disk, string $path): string => $directory.DIRECTORY_SEPARATOR.$disk.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path),
        );

        if ($result['failed'] !== []) {
            return $this->check('K-5', false, count($result['failed']).' dokumen hilang atau isinya berubah.', $result['failed']);
        }

        return $this->check('K-5', true, $result['restored'] === 0
            ? 'Cadangan tidak memuat dokumen unggahan.'
            : $result['restored'].' dokumen diekstrak dan checksum-nya cocok.');
    }

    /**
     * @param  array<string, array{expected: int, restored: int, skipped_columns: list<string>, missing: bool}>  $tables
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function checkSummary(BackupArchive $archive, array $tables): array
    {
        $summary = (array) ($archive->manifest()['summary'] ?? []);
        $items = [];
        $passed = true;

        foreach (BackupFormat::SUMMARY_TABLES as $table => $label) {
            $expected = (int) ($summary[$table] ?? 0);
            $restored = $tables[$table]['restored'] ?? 0;
            $passed = $passed && $expected === $restored;
            $items[] = "{$label}: {$restored}".($expected === $restored ? '' : " (di cadangan {$expected})");
        }

        return $this->check('K-6', $passed, $passed
            ? 'Data praktik di ruang uji sama dengan saat dicadangkan.'
            : 'Data praktik di ruang uji tidak sama dengan saat dicadangkan.', $items);
    }

    /**
     * @param  list<string>  $items
     * @return array{label: string, passed: bool, detail: string, items: list<string>}
     */
    private function check(string $code, bool $passed, string $detail, array $items = []): array
    {
        return ['label' => self::LABELS[$code], 'passed' => $passed, 'detail' => $detail, 'items' => $items];
    }
}
