<?php

namespace App\Backup;

use App\Enums\BackupKind;
use App\Enums\BackupStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Menyelaraskan daftar cadangan dengan berkas di folder penyimpanan, dan menghapus cadangan terjadwal yang lama.
 */
class BackupRegistry
{
    /**
     * Daftarkan berkas cadangan yang ada di folder tetapi belum tercatat (mis. sesudah pemulihan penuh
     * atau berkas disalin manual ke storage/app/private/backups).
     *
     * @return int jumlah berkas yang baru didaftarkan
     */
    public function sync(): int
    {
        $disk = Storage::disk(BackupFormat::DISK);
        $known = Backup::query()->pluck('file_name')->all();
        $added = 0;

        foreach ($disk->files(BackupFormat::DIRECTORY) as $path) {
            $name = basename($path);
            if (! str_ends_with($name, '.zip') || in_array($name, $known, true)) {
                continue;
            }

            try {
                $archive = BackupArchive::open($disk->path($path));
            } catch (BusinessRuleException) {
                continue;
            }

            $manifest = $archive->manifest();
            $archive->close();
            $tables = (array) $manifest['tables'];
            $creator = (int) ($manifest['created_by']['id'] ?? 0);

            Backup::query()->create([
                'file_name' => $name,
                'path' => $path,
                'size_bytes' => (int) $disk->size($path),
                'kind' => BackupKind::tryFrom((string) ($manifest['kind'] ?? '')) ?? BackupKind::Manual,
                'status' => BackupStatus::Completed,
                'tables_count' => count($tables),
                'rows_count' => (int) array_sum(array_map(fn ($info): int => (int) (is_array($info) ? ($info['rows'] ?? 0) : 0), $tables)),
                'files_count' => count((array) ($manifest['files'] ?? [])),
                'manifest' => BackupFormat::brief($manifest),
                'created_by' => $creator > 0 && User::query()->whereKey($creator)->exists() ? $creator : null,
            ]);
            $added++;
        }

        return $added;
    }

    /**
     * Simpan hanya cadangan terjadwal terbaru sebanyak KEEP_SCHEDULED.
     *
     * @return int jumlah cadangan yang dihapus
     */
    public function prune(): int
    {
        $old = Backup::query()
            ->where('kind', BackupKind::Scheduled)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->offset(BackupFormat::KEEP_SCHEDULED)->limit(PHP_INT_MAX)
            ->get();

        foreach ($old as $backup) {
            $this->delete($backup);
        }

        return $old->count();
    }

    public function delete(Backup $backup): void
    {
        Storage::disk(BackupFormat::DISK)->delete($backup->path);
        $backup->delete();
    }
}
