<?php

namespace App\Models\Simulation;

use App\Enums\NetworkUnitType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jejaring Puskesmas di satu desa: Posyandu, Puskesmas Pembantu, Poskesdes, atau lainnya.
 */
#[Fillable(['sim_workspace_id', 'sim_region_id', 'type', 'code', 'name', 'address', 'cadre_count', 'is_active'])]
class SimNetworkUnit extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NetworkUnitType::class,
            'cadre_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }

    /**
     * @return HasMany<SimProgramTarget, $this>
     */
    public function programTargets(): HasMany
    {
        return $this->hasMany(SimProgramTarget::class);
    }
}
