<?php

namespace App\Models\Simulation;

use App\Enums\RegionType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Desa/kelurahan wilayah kerja Puskesmas (U-06 "Profil fasilitas dan wilayah"): jumlah penduduk,
 * jumlah KK, sumber dan periode data.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'code', 'name', 'type', 'population', 'households', 'data_source', 'data_year'])]
class SimRegion extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => RegionType::class,
            'population' => 'integer',
            'households' => 'integer',
            'data_year' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return HasMany<SimNetworkUnit, $this>
     */
    public function networkUnits(): HasMany
    {
        return $this->hasMany(SimNetworkUnit::class);
    }

    /**
     * @return HasMany<SimTargetEstimate, $this>
     */
    public function targetEstimates(): HasMany
    {
        return $this->hasMany(SimTargetEstimate::class);
    }

    /**
     * @return HasMany<SimProgramTarget, $this>
     */
    public function programTargets(): HasMany
    {
        return $this->hasMany(SimProgramTarget::class);
    }
}
