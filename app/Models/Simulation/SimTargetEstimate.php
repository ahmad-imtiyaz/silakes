<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tabel sasaran: angka perkiraan satu kelompok sasaran di satu desa untuk satu tahun, beserta sumbernya.
 */
#[Fillable(['sim_workspace_id', 'sim_region_id', 'target_group', 'year', 'estimated_count', 'data_source'])]
class SimTargetEstimate extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'estimated_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }
}
