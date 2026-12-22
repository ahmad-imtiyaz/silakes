<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bangsal rawat inap.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'code', 'name'])]
class SimWard extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return HasMany<SimBed, $this>
     */
    public function beds(): HasMany
    {
        return $this->hasMany(SimBed::class);
    }
}
