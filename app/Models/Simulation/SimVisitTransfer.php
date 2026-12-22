<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan alih poli.
 */
#[Fillable(['sim_workspace_id', 'sim_visit_id', 'from_unit_id', 'to_unit_id', 'reason', 'transferred_at'])]
class SimVisitTransfer extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transferred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'from_unit_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'to_unit_id');
    }
}
