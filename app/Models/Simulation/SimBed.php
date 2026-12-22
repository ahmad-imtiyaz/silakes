<?php

namespace App\Models\Simulation;

use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tempat tidur. Kebenaran hunian ada di SimBedOccupancy.
 */
#[Fillable(['sim_workspace_id', 'sim_ward_id', 'code', 'room_name', 'bed_class', 'status'])]
class SimBed extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bed_class' => BedClass::class,
            'status' => BedStatus::class,
        ];
    }

    /**
     * @return BelongsTo<SimWard, $this>
     */
    public function ward(): BelongsTo
    {
        return $this->belongsTo(SimWard::class, 'sim_ward_id');
    }

    /**
     * @return HasMany<SimBedOccupancy, $this>
     */
    public function occupancies(): HasMany
    {
        return $this->hasMany(SimBedOccupancy::class);
    }

    /**
     * @return HasOne<SimBedOccupancy, $this>
     */
    public function activeOccupancy(): HasOne
    {
        return $this->hasOne(SimBedOccupancy::class)->whereNull('to_at');
    }
}
