<?php

namespace App\Actions\Backup;

use App\Backup\BackupRegistry;
use App\Models\Backup;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class DeleteBackup
{
    public function __construct(private BackupRegistry $registry) {}

    public function handle(Backup $backup, User $by): void
    {
        Gate::forUser($by)->authorize('manage-backups');

        activity('app')->event('backup_deleted')->causedBy($by)
            ->withProperties(['file' => $backup->file_name])
            ->log("Cadangan dihapus: {$backup->file_name}");

        $this->registry->delete($backup);
    }
}
