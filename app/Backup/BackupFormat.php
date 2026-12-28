<?php

namespace App\Backup;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Aturan format berkas cadangan SILAKES (docs/erd/16-cadangan-pemulihan.md):
 * zip berisi LABEL.txt, manifest.json, database/{tabel}.jsonl, dan files/{disk}/{jalur}.
 */
final class BackupFormat
{
    public const VERSION = 1;

    public const DISK = 'local';

    public const DIRECTORY = 'backups';

    public const TEST_DIRECTORY = 'restore-tests';

    public const LABEL = 'DATA SIMULASI – BUKAN DATA PASIEN NYATA';

    /** Cadangan terjadwal yang disimpan; yang lebih lama dihapus otomatis. */
    public const KEEP_SCHEDULED = 14;

    /**
     * Tabel yang tidak dicadangkan: data sementara, daftar migrasi (dicatat di manifest), dan catatan cadangan itu sendiri.
     */
    public const EXCLUDED_TABLES = [
        'migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'backups', 'restore_tests', 'workspace_restores',
    ];

    /** Disk dokumen yang ikut dicadangkan. */
    public const FILE_DISKS = ['local', 'public'];

    /** Folder yang tidak ikut dicadangkan. */
    public const EXCLUDED_PREFIXES = ['backups/', 'restore-tests/', 'livewire-tmp/'];

    /** Tabel ringkasan data praktik (K-6). */
    public const SUMMARY_TABLES = [
        'users' => 'Pengguna',
        'practicum_sessions' => 'Sesi praktikum',
        'sim_workspaces' => 'Ruang simulasi',
        'sim_patients' => 'Pasien simulasi',
        'sim_visits' => 'Kunjungan simulasi',
    ];

    /**
     * Tabel aplikasi yang dicadangkan, urut nama.
     *
     * @return list<string>
     */
    public static function tables(?Connection $connection = null): array
    {
        $schema = ($connection ?? DB::connection())->getSchemaBuilder();
        $tables = $schema->getTableListing($schema->getCurrentSchemaListing(), false);

        $tables = array_values(array_filter(
            $tables,
            fn (string $table): bool => ! in_array($table, self::EXCLUDED_TABLES, true) && ! str_starts_with($table, 'sqlite_'),
        ));
        sort($tables);

        return $tables;
    }

    public static function skipsFile(string $path): bool
    {
        if (str_starts_with(basename($path), '.')) {
            return true;
        }

        foreach (self::EXCLUDED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function tableEntry(string $table): string
    {
        return 'database/'.$table.'.jsonl';
    }

    public static function fileEntry(string $disk, string $path): string
    {
        return 'files/'.$disk.'/'.$path;
    }

    /**
     * Ringkasan manifest yang disimpan di tabel backups (tanpa daftar berkas dan checksum).
     *
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    public static function brief(array $manifest): array
    {
        $tables = [];
        foreach ((array) ($manifest['tables'] ?? []) as $name => $info) {
            $tables[(string) $name] = (int) (is_array($info) ? ($info['rows'] ?? 0) : 0);
        }

        $migrations = array_values((array) ($manifest['migrations'] ?? []));

        return [
            'format' => $manifest['format'] ?? null,
            'driver' => $manifest['driver'] ?? null,
            'created_at' => $manifest['created_at'] ?? null,
            'last_migration' => $migrations === [] ? null : end($migrations),
            'migrations_count' => count($migrations),
            'tables' => $tables,
            'summary' => $manifest['summary'] ?? [],
            'workspaces' => $manifest['workspaces'] ?? [],
        ];
    }
}
