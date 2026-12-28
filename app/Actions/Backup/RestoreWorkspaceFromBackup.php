<?php

namespace App\Actions\Backup;

use App\Backup\BackupArchive;
use App\Backup\BackupFormat;
use App\Backup\TableInserter;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use App\Models\SimWorkspace;
use App\Models\SimWorkspaceArchive;
use App\Models\User;
use App\Models\WorkspaceRestore;
use App\Simulation\SimActivity;
use App\Simulation\SimTables;
use App\Simulation\WorkspaceArchiver;
use App\Simulation\WorkspaceData;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Memulihkan data satu ruang simulasi (sesi praktik) dari cadangan yang lulus uji pemulihan.
 * Data ruang saat ini diarsipkan dulu, sama seperti reset ("setelah salinan hasil praktik disimpan").
 */
class RestoreWorkspaceFromBackup
{
    public function __construct(
        private WorkspaceData $data,
        private WorkspaceArchiver $archiver,
        private SimActivity $activity,
    ) {}

    public function handle(Backup $backup, SimWorkspace $workspace, User $by, string $reason): WorkspaceRestore
    {
        Gate::forUser($by)->authorize('manage-backups');

        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Alasan pemulihan wajib diisi.');
        }

        $backup->loadMissing('latestTest');
        if (! $backup->passedLatestTest()) {
            throw new BusinessRuleException('Cadangan ini belum lulus uji pemulihan. Jalankan uji pemulihan pada ruang uji lebih dulu.');
        }

        $entry = collect($backup->workspaces())->firstWhere('id', $workspace->id)
            ?? throw new BusinessRuleException('Ruang simulasi ini tidak ada di cadangan.');

        if ((int) $entry['practicum_session_id'] !== $workspace->practicum_session_id
            || $entry['owner_type'] !== $workspace->owner_type
            || (int) $entry['owner_id'] !== (int) $workspace->owner_id) {
            throw new BusinessRuleException('Ruang simulasi di cadangan bukan ruang yang sama dengan ruang di aplikasi sekarang.');
        }

        if (($entry['seeded_at'] ?? null) === null) {
            throw new BusinessRuleException('Saat cadangan dibuat, ruang ini belum berisi data simulasi.');
        }

        if ($workspace->submission?->status === SubmissionStatus::Graded) {
            throw new BusinessRuleException('Hasil kerja ruang ini sudah dinilai sehingga datanya tidak bisa diganti.');
        }

        $archive = BackupArchive::open($backup->absolutePath());

        try {
            $rows = $this->workspaceRows($archive, $workspace->id);
            $number = $workspace->reset_count + 1;
            $archiveReason = 'Sebelum dipulihkan dari cadangan '.$backup->file_name.': '.$reason;
            $path = $this->archiver->store($workspace, $by, $archiveReason, $number, 'pulih');

            try {
                return DB::transaction(function () use ($archive, $backup, $workspace, $by, $reason, $archiveReason, $rows, $number, $path, $entry): WorkspaceRestore {
                    /** @var SimWorkspaceArchive $saved */
                    $saved = $workspace->archives()->create([
                        'reset_number' => $number,
                        'snapshot_path' => $path,
                        'reason' => $archiveReason,
                        'archived_by' => $by->id,
                    ]);

                    $this->data->wipe($workspace);
                    $workspace->stepProgress()->delete();

                    $inserter = new TableInserter(DB::connection());
                    $restored = 0;
                    foreach ($rows as $table => $tableRows) {
                        $restored += $inserter->insert($table, $tableRows)['inserted'];
                    }

                    $this->restoreAttachments($archive, $rows['sim_record_attachments'] ?? []);

                    $workspace->forceFill([
                        'seeded_at' => Carbon::parse((string) $entry['seeded_at']),
                        'reset_count' => $number,
                    ])->save();

                    /** @var WorkspaceRestore $restore */
                    $restore = WorkspaceRestore::query()->create([
                        'backup_id' => $backup->id,
                        'backup_file_name' => $backup->file_name,
                        'backup_created_at' => $backup->created_at,
                        'restore_test_id' => $backup->latestTest?->id,
                        'sim_workspace_id' => $workspace->id,
                        'sim_workspace_archive_id' => $saved->id,
                        'rows_restored' => $restored,
                        'reason' => $reason,
                        'restored_by' => $by->id,
                    ]);

                    $this->activity->log(
                        event: 'workspace_restored',
                        description: 'Data ruang dipulihkan dari cadangan '.$backup->file_name,
                        subject: $restore,
                        properties: ['backup' => $backup->file_name, 'rows' => $restored],
                        reason: $reason,
                        workspace: $workspace,
                        causer: $by,
                    );

                    return $restore;
                });
            } catch (QueryException $e) {
                Storage::disk(WorkspaceArchiver::DISK)->delete($path);
                report($e);

                throw new BusinessRuleException('Data cadangan tidak bisa dipasang ke ruang ini karena tidak cocok dengan data aplikasi sekarang (misalnya akun atau langkah skenario yang dirujuk sudah dihapus). Data ruang tidak diubah.');
            } catch (Throwable $e) {
                Storage::disk(WorkspaceArchiver::DISK)->delete($path);

                throw $e;
            }
        } finally {
            $archive->close();
        }
    }

    /**
     * Baris milik ruang ini per tabel, urut induk → turunan dan urut id (rujukan ke baris sebelumnya tetap sah).
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function workspaceRows(BackupArchive $archive, int $workspaceId): array
    {
        $tables = $archive->tables();
        $result = [];

        foreach ([...SimTables::inDependencyOrder(), 'step_progress'] as $table) {
            if (! isset($tables[$table])) {
                continue;
            }

            $rows = [];
            foreach ($archive->rows($table) as $row) {
                if ((int) ($row['sim_workspace_id'] ?? 0) === $workspaceId) {
                    $rows[] = $row;
                }
            }

            usort($rows, fn (array $a, array $b): int => (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
            $result[$table] = $rows;
        }

        return $result;
    }

    /**
     * Berkas lampiran RME tidak dihapus saat reset; bila hilang, ambil dari cadangan.
     *
     * @param  list<array<string, mixed>>  $attachments
     */
    private function restoreAttachments(BackupArchive $archive, array $attachments): void
    {
        $disk = Storage::disk('local');

        foreach ($attachments as $attachment) {
            $path = (string) ($attachment['path'] ?? '');
            if ($path !== '' && ! $disk->exists($path)) {
                $archive->extract(BackupFormat::fileEntry('local', $path), $disk->path($path));
            }
        }
    }
}
