<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat impor master indikator mutu (semua-atau-tidak: hanya impor yang berhasil yang tercatat).
 *
 * @property list<string>|null $added_units
 */
#[Fillable(['sim_workspace_id', 'file_name', 'row_count', 'added_count', 'updated_count', 'unchanged_count', 'added_units', 'imported_by', 'importer_sim_role'])]
class SimQualityImport extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'added_units' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
