<?php

namespace App\Console\Commands;

use App\Backup\BackupArchive;
use App\Backup\BackupFormat;
use App\Backup\BackupImporter;
use App\Backup\BackupRegistry;
use App\Backup\RestoreTester;
use App\Enums\RestoreTestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

use function Laravel\Prompts\confirm;

/**
 * Pemulihan penuh (darurat server): seluruh basis data dan dokumen diganti isi cadangan.
 * Sengaja hanya lewat terminal dan wajib --force; cadangan diuji dulu di ruang uji.
 */
class RestoreBackupCommand extends Command
{
    protected $signature = 'silakes:restore
        {file : Nama berkas di storage/app/private/backups atau jalur lengkap berkas cadangan}
        {--force : Benar-benar memulihkan (tanpa ini hanya menampilkan isi cadangan)}';

    protected $description = 'Pulihkan SELURUH basis data dan dokumen dari berkas cadangan (darurat)';

    public function handle(RestoreTester $tester, BackupImporter $importer, BackupRegistry $registry, Migrator $migrator): int
    {
        $path = $this->resolvePath((string) $this->argument('file'));

        try {
            $archive = BackupArchive::open($path);
        } catch (BusinessRuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $manifest = $archive->manifest();
        $tables = $archive->tables();
        $this->components->info('Isi cadangan '.basename($path));
        $this->components->twoColumnDetail('Dibuat', (string) ($manifest['created_at'] ?? '-'));
        $this->components->twoColumnDetail('Basis data asal', (string) ($manifest['driver'] ?? '-'));
        $this->components->twoColumnDetail('Tabel / baris', count($tables).' / '.number_format(array_sum(array_column($tables, 'rows')), 0, ',', '.'));
        $this->components->twoColumnDetail('Dokumen', (string) count($archive->files()));
        foreach (BackupFormat::SUMMARY_TABLES as $table => $label) {
            $this->components->twoColumnDetail($label, (string) ($manifest['summary'][$table] ?? 0));
        }

        $known = array_keys($migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]));
        $unknown = array_diff($archive->migrations(), $known);
        $archive->close();

        if ($unknown !== []) {
            $this->components->error('Cadangan berasal dari versi aplikasi lain ('.count($unknown).' migrasi tidak dikenal). Pemulihan dibatalkan.');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $this->components->warn('Belum ada yang diubah. Tambahkan --force untuk mengganti SELURUH data dengan isi cadangan ini.');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive() && ! confirm('Semua data dan dokumen sekarang akan diganti isi cadangan. Lanjutkan?', default: false)) {
            $this->components->warn('Dibatalkan.');

            return self::FAILURE;
        }

        $this->components->info('Menguji cadangan pada ruang uji lebih dulu…');
        $test = $tester->run($path);

        if ($test['status'] !== RestoreTestStatus::Passed) {
            foreach ($test['checks'] as $code => $check) {
                if (! $check['passed']) {
                    $this->components->error("{$code} {$check['label']}: {$check['detail']}");
                }
            }
            $this->components->error('Cadangan tidak lulus uji pemulihan. Data tidak diubah.');

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('Uji pemulihan', '<fg=green>lulus</> ('.$test['duration_ms'].' ms)');

        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        // migrate:fresh sengaja diblokir di produksi (DB::prohibitDestructiveCommands), jadi tabel dihapus
        // langsung di sini: perintah ini sudah meminta --force, konfirmasi, dan lulus uji pemulihan.
        $this->components->task('Menghapus tabel lama', fn () => Schema::dropAllTables());

        $migrated = false;
        $this->components->task('Membuat ulang tabel (migrate)', function () use (&$migrated): bool {
            return $migrated = $this->callSilently('migrate', ['--force' => true]) === 0;
        });

        if (! $migrated) {
            $this->components->error('Migrasi gagal; basis data sekarang kosong. Perbaiki masalahnya lalu jalankan perintah ini lagi dengan berkas yang sama.');

            return self::FAILURE;
        }

        $archive = BackupArchive::open($path);
        $this->components->task('Memasukkan data dari cadangan', function () use ($importer, $archive): void {
            Schema::disableForeignKeyConstraints();
            try {
                $importer->importAll($archive, DB::connection());
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        });

        $files = ['restored' => 0, 'failed' => []];
        $this->components->task('Menyalin dokumen', function () use ($importer, $archive, &$files): bool {
            $files = $importer->restoreFiles($archive, fn (string $disk, string $file): string => Storage::disk($disk)->path($file));

            return $files['failed'] === [];
        });
        $archive->close();

        $registry->sync();
        $backup = Backup::query()->where('file_name', basename($path))->first();
        $backup?->restoreTests()->create([
            'status' => $test['status'],
            'checks' => $test['checks'],
            'tables' => $test['tables'],
            'duration_ms' => $test['duration_ms'],
            'notes' => 'Uji otomatis sebelum pemulihan penuh lewat terminal.',
        ]);

        activity('app')->event('backup_full_restore')
            ->withProperties(['file' => basename($path), 'files_failed' => count($files['failed'])])
            ->log('Seluruh data dipulihkan dari cadangan '.basename($path).' lewat terminal');

        $this->components->info('Pemulihan penuh selesai. Jalankan php artisan optimize:clear bila tampilan masih memakai data lama.');

        return self::SUCCESS;
    }

    private function resolvePath(string $file): string
    {
        if (is_file($file)) {
            return $file;
        }

        return Storage::disk(BackupFormat::DISK)->path(BackupFormat::DIRECTORY.'/'.basename($file));
    }
}
