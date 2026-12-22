<?php

namespace App\Models\Simulation;

use App\Enums\FacilityType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fasilitas simulasi fiktif (RS / Puskesmas).
 */
#[Fillable(['sim_workspace_id', 'type', 'code', 'name', 'address', 'logo_path'])]
class SimFacility extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FacilityType::class,
        ];
    }

    /**
     * @return HasMany<SimServiceUnit, $this>
     */
    public function serviceUnits(): HasMany
    {
        return $this->hasMany(SimServiceUnit::class);
    }

    /**
     * @return HasMany<SimWard, $this>
     */
    public function wards(): HasMany
    {
        return $this->hasMany(SimWard::class);
    }

    /**
     * @return HasMany<SimEmployee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(SimEmployee::class);
    }

    /**
     * @return HasMany<SimVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SimVisit::class);
    }
}
