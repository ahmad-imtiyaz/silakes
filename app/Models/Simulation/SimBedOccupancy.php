<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat hunian tempat tidur. active_bed_id (kolom generated) mencegah hunian ganda.
 */
#[Fillable(['sim_workspace_id', 'sim_admission_id', 'sim_bed_id', 'from_at', 'to_at', 'move_reason'])]
class SimBedOccupancy extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_at' => 'datetime',
            'to_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimAdmission, $this>
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(SimAdmission::class, 'sim_admission_id');
    }

    /**
     * @return BelongsTo<SimBed, $this>
     */
    public function bed(): BelongsTo
    {
        return $this->belongsTo(SimBed::class, 'sim_bed_id');
    }
}
