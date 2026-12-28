<?php

namespace App\Backup;

use App\Enums\BackupKind;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Practicum\SessionMonitor;
use App\Simulation\SimTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Menulis berkas cadangan: seluruh tabel aplikasi (satu berkas JSONL per tabel) + dokumen di disk local & public.
 */
class BackupWriter
{
    /**
     * Nama berkas baru yang belum dipakai.
     */
    public function fileName(): string
    {
        $base = 'silakes-cadangan-'.now()->format('Ymd-His');
        $name = $base.'.zip';
        $disk = Storage::disk(BackupFormat::DISK);

        for ($i = 2; $disk->exists(BackupFormat::DIRECTORY.'/'.$name); $i++) {
            $name = $base.'-'.$i.'.zip';
        }

        return $name;
    }

    /**
     * @return array{file_name: string, path: string, size_bytes: int, tables_count: int, rows_count: int, files_count: int, manifest: array<string, mixed>}
     */
    public function write(string $fileName, BackupKind $kind, ?User $by): array
    {
        $disk = Storage::disk(BackupFormat::DISK);
        $path = BackupFormat::DIRECTORY.'/'.$fileName;
        $temp = BackupFormat::DIRECTORY.'/.tmp-'.Str::random(10);
        $disk->makeDirectory($temp);

        $zip = new ZipArchive;
        $partial = $disk->path($path.'.part');
        $partialPath = $path.'.part';

        try {
            if ($zip->open($partial, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Berkas cadangan tidak bisa dibuat di folder penyimpanan.');
            }

            [$tables, $workspaceRows] = $this->writeTables($zip, $disk->path($temp));
            $files = $this->addFiles($zip);

            $manifest = [
                'format' => BackupFormat::VERSION,
                'app' => config('app.name'),
                'label' => BackupFormat::LABEL,
                'created_at' => now()->toIso8601String(),
                'created_by' => $by === null ? null : ['id' => $by->id, 'name' => $by->name],
                'kind' => $kind->value,
                'driver' => DB::connection()->getDriverName(),
                'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all(),
                'tables' => $tables,
                'files' => $files,
                'summary' => array_map(fn (string $table): int => $tables[$table]['rows'] ?? 0, array_combine(array_keys(BackupFormat::SUMMARY_TABLES), array_keys(BackupFormat::SUMMARY_TABLES))),
                'workspaces' => $this->workspaces($workspaceRows),
            ];

            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $zip->addFromString('LABEL.txt', implode("\n", [
                BackupFormat::LABEL,
                '',
                'Berkas cadangan '.config('app.name').' (basis data + dokumen).',
                'Dibuat: '.now()->translatedFormat('d M Y H:i').($by === null ? ' (terjadwal)' : ' oleh '.$by->name),
                'Isi: '.count($tables).' tabel, '.array_sum(array_column($tables, 'rows')).' baris, '.count($files).' dokumen.',
                'Pulihkan hanya lewat menu Cadangan & Pemulihan atau perintah php artisan silakes:restore.',
            ])."\n");

            if (! $zip->close()) {
                throw new RuntimeException('Berkas cadangan gagal ditutup (ruang penyimpanan penuh?).');
            }

            $path = $this->finalize($path);
        } finally {
            $disk->deleteDirectory($temp);
            if ($disk->exists($partialPath)) {
                $disk->delete($partialPath);
            }
        }

        return [
            'file_name' => basename($path),
            'path' => $path,
            'size_bytes' => (int) $disk->size($path),
            'tables_count' => count($tables),
            'rows_count' => (int) array_sum(array_column($tables, 'rows')),
            'files_count' => count($files),
            'manifest' => BackupFormat::brief($manifest),
        ];
    }

    /**
     * Beri nama akhir pada berkas .part. Di Windows nama yang baru dihapus kadang masih terkunci sesaat
     * (mis. dipindai antivirus), jadi coba lagi sebentar lalu pakai nama lain.
     */
    private function finalize(string $path): string
    {
        $disk = Storage::disk(BackupFormat::DISK);
        $base = substr($path, 0, -4);
        $candidates = [$path, $base.'-2.zip', $base.'-3.zip'];

        foreach ($candidates as $candidate) {
            if ($candidate !== $path && $disk->exists($candidate)) {
                continue;
            }

            for ($attempt = 0; $attempt < 3; $attempt++) {
                if ($disk->move($path.'.part', $candidate)) {
                    return $candidate;
                }
                usleep(200_000);
            }
        }

        throw new RuntimeException('Berkas cadangan selesai ditulis tetapi tidak bisa diberi nama akhir.');
    }

    /**
     * @return array{0: array<string, array{rows: int, sha256: string, file: string}>, 1: array<int, int>}
     */
    private function writeTables(ZipArchive $zip, string $tempDir): array
    {
        $tables = [];
        $workspaceRows = [];
        $workspaceTables = [...SimTables::inDependencyOrder(), 'step_progress'];

        foreach (BackupFormat::tables() as $table) {
            $file = $tempDir.DIRECTORY_SEPARATOR.$table.'.jsonl';
            $handle = fopen($file, 'wb') ?: throw new RuntimeException("Berkas sementara untuk tabel {$table} tidak bisa dibuat.");
            $columns = DB::getSchemaBuilder()->getColumnListing($table);
            $countWorkspace = in_array($table, $workspaceTables, true) && in_array('sim_workspace_id', $columns, true);
            $rows = 0;

            $query = DB::table($table);
            $cursor = in_array('id', $columns, true) ? $query->orderBy('id')->lazyById(500) : $query->cursor();

            foreach ($cursor as $row) {
                $values = get_object_vars($row);
                fwrite($handle, RowCodec::encode($values)."\n");
                $rows++;

                if ($countWorkspace && $values['sim_workspace_id'] !== null) {
                    $id = (int) $values['sim_workspace_id'];
                    $workspaceRows[$id] = ($workspaceRows[$id] ?? 0) + 1;
                }
            }

            fclose($handle);
            $entry = BackupFormat::tableEntry($table);
            $zip->addFile($file, $entry);
            $tables[$table] = ['rows' => $rows, 'sha256' => (string) hash_file('sha256', $file), 'file' => $entry];
        }

        return [$tables, $workspaceRows];
    }

    /**
     * @return list<array{disk: string, path: string, size: int, sha256: string}>
     */
    private function addFiles(ZipArchive $zip): array
    {
        $files = [];

        foreach (BackupFormat::FILE_DISKS as $diskName) {
            $disk = Storage::disk($diskName);

            foreach ($disk->allFiles() as $path) {
                if (BackupFormat::skipsFile($path)) {
                    continue;
                }

                $absolute = $disk->path($path);
                $zip->addFile($absolute, BackupFormat::fileEntry($diskName, $path));
                $files[] = [
                    'disk' => $diskName,
                    'path' => $path,
                    'size' => (int) filesize($absolute),
                    'sha256' => (string) hash_file('sha256', $absolute),
                ];
            }
        }

        return $files;
    }

    /**
     * Ruang simulasi yang bisa dipulihkan dari cadangan ini.
     *
     * @param  array<int, int>  $rows  id ruang => jumlah baris data simulasi
     * @return array<int, array<string, mixed>>
     */
    private function workspaces(array $rows): array
    {
        return SimWorkspace::query()
            ->with(['owner', 'session.scenario:id,title'])
            ->orderBy('id')
            ->get()
            ->map(fn (SimWorkspace $workspace): array => [
                'id' => $workspace->id,
                'practicum_session_id' => $workspace->practicum_session_id,
                'owner_type' => $workspace->owner_type,
                'owner_id' => (int) $workspace->owner_id,
                'name' => SessionMonitor::groupName($workspace),
                'session' => (string) $workspace->session->scenario->title,
                'starts_at' => $workspace->session->starts_at->toIso8601String(),
                'seeded_at' => $workspace->seeded_at?->toIso8601String(),
                'rows' => $rows[$workspace->id] ?? 0,
            ])
            ->values()
            ->all();
    }
}
