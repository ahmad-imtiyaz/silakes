<?php

namespace App\Backup;

use Illuminate\Database\Connection;

/**
 * Memasukkan seluruh isi cadangan ke sebuah koneksi basis data (ruang uji atau, lewat terminal, basis data aplikasi).
 */
class BackupImporter
{
    /**
     * @return array<string, array{expected: int, restored: int, skipped_columns: list<string>, missing: bool}>
     */
    public function importAll(BackupArchive $archive, Connection $connection): array
    {
        $inserter = new TableInserter($connection);
        $schema = $connection->getSchemaBuilder();
        $result = [];

        foreach ($archive->tables() as $table => $info) {
            if (! $schema->hasTable($table)) {
                $result[$table] = ['expected' => (int) $info['rows'], 'restored' => 0, 'skipped_columns' => [], 'missing' => true];

                continue;
            }

            $inserted = $inserter->insert($table, $archive->rows($table));
            $result[$table] = [
                'expected' => (int) $info['rows'],
                'restored' => $inserted['inserted'],
                'skipped_columns' => $inserted['skipped_columns'],
                'missing' => false,
            ];
        }

        return $result;
    }

    /**
     * Salin dokumen dari cadangan ke folder tujuan (fungsi $target memberi jalur absolut untuk disk + jalur).
     *
     * @param  callable(string, string): string  $target
     * @return array{restored: int, failed: list<string>}
     */
    public function restoreFiles(BackupArchive $archive, callable $target): array
    {
        $restored = 0;
        $failed = [];

        foreach ($archive->files() as $file) {
            $destination = $target($file['disk'], $file['path']);

            if ($archive->extract(BackupFormat::fileEntry($file['disk'], $file['path']), $destination)
                && hash_file('sha256', $destination) === $file['sha256']) {
                $restored++;
            } else {
                $failed[] = $file['disk'].'/'.$file['path'];
            }
        }

        return ['restored' => $restored, 'failed' => $failed];
    }
}
