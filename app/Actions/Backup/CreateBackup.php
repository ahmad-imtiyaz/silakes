<?php

namespace App\Actions\Backup;

use App\Backup\BackupRegistry;
use App\Backup\BackupWriter;
use App\Enums\BackupKind;
use App\Enums\BackupStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Backup;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Buat cadangan basis data + dokumen. Manual oleh Kepala Lab, atau terjadwal (tanpa pengguna) lewat silakes:backup.
 */
class CreateBackup
{
    public function __construct(private BackupWriter $writer, private BackupRegistry $registry) {}

    public function handle(?User $by, BackupKind $kind = BackupKind::Manual): Backup
    {
        if ($by !== null) {
            Gate::forUser($by)->authorize('manage-backups');
        }

        $fileName = $this->writer->fileName();

        try {
            $result = $this->writer->write($fileName, $kind, $by);
        } catch (Throwable $e) {
            report($e);

            Backup::query()->create([
                'file_name' => $fileName,
                'path' => 'backups/'.$fileName,
                'kind' => $kind,
                'status' => BackupStatus::Failed,
                'error' => $e->getMessage(),
                'created_by' => $by?->id,
            ]);

            throw new BusinessRuleException('Cadangan gagal dibuat: '.$e->getMessage());
        }

        $fileName = $result['file_name'];
        $backup = Backup::query()->create([
            ...$result,
            'kind' => $kind,
            'status' => BackupStatus::Completed,
            'created_by' => $by?->id,
        ]);

        activity('app')->event('backup_created')->causedBy($by)->performedOn($backup)
            ->withProperties(['file' => $fileName, 'kind' => $kind->value, 'rows' => $result['rows_count'], 'files' => $result['files_count']])
            ->log("Cadangan dibuat: {$fileName}");

        if ($kind === BackupKind::Scheduled) {
            $this->registry->prune();
        }

        return $backup;
    }
}
