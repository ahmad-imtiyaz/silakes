<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pemulihan satu ruang simulasi dari cadangan yang lulus uji pemulihan.
 *
 * Aktivitas antara waktu cadangan dibuat dan waktu pemulihan bukan lagi bagian dari percobaan berjalan
 * (datanya sudah diganti isi cadangan), lihat SimWorkspace::discardedWindows().
 */
#[Fillable(['backup_id', 'backup_file_name', 'backup_created_at', 'restore_test_id', 'sim_workspace_id', 'sim_workspace_archive_id', 'rows_restored', 'reason', 'restored_by'])]
class WorkspaceRestore extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'backup_created_at' => 'datetime',
            'rows_restored' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Backup, $this>
     */
    public function backup(): BelongsTo
    {
        return $this->belongsTo(Backup::class);
    }

    /**
     * @return BelongsTo<RestoreTest, $this>
     */
    public function restoreTest(): BelongsTo
    {
        return $this->belongsTo(RestoreTest::class);
    }

    /**
     * @return BelongsTo<SimWorkspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SimWorkspace::class, 'sim_workspace_id');
    }

    /**
     * @return BelongsTo<SimWorkspaceArchive, $this>
     */
    public function archive(): BelongsTo
    {
        return $this->belongsTo(SimWorkspaceArchive::class, 'sim_workspace_archive_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function restorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }
}
