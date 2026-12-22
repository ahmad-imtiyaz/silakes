<?php

namespace App\Models\Simulation;

use App\Enums\AdmissionEntrySource;
use App\Enums\BedClass;
use App\Enums\DischargeStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Episode rawat inap (selalu terikat satu kunjungan).
 */
#[Fillable(['sim_workspace_id', 'sim_visit_id', 'entry_source', 'bed_class_entitlement', 'admitted_at', 'discharged_at', 'discharge_status'])]
class SimAdmission extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_source' => AdmissionEntrySource::class,
            'bed_class_entitlement' => BedClass::class,
            'admitted_at' => 'datetime',
            'discharged_at' => 'datetime',
            'discharge_status' => DischargeStatus::class,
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
     * @return HasMany<SimBedOccupancy, $this>
     */
    public function occupancies(): HasMany
    {
        return $this->hasMany(SimBedOccupancy::class)->orderBy('from_at');
    }

    /**
     * @return HasOne<SimBedOccupancy, $this>
     */
    public function activeOccupancy(): HasOne
    {
        return $this->hasOne(SimBedOccupancy::class)->whereNull('to_at');
    }
}
