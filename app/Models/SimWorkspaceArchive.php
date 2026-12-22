<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arsip hasil kerja yang dibuat sebelum workspace di-reset.
 */
#[Fillable(['sim_workspace_id', 'reset_number', 'snapshot_path', 'reason', 'archived_by'])]
class SimWorkspaceArchive extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reset_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimWorkspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SimWorkspace::class, 'sim_workspace_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }
}
