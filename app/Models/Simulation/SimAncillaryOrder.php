<?php

namespace App\Models\Simulation;

use App\Enums\AncillaryOrderStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Permintaan lab/radiologi/farmasi. Hasil = teks fiktif dari paket data.
 */
#[Fillable(['sim_workspace_id', 'sim_visit_id', 'sim_service_unit_id', 'sim_service_type_id', 'status', 'requested_at', 'processing_at', 'completed_at', 'result_text'])]
class SimAncillaryOrder extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AncillaryOrderStatus::class,
            'requested_at' => 'datetime',
            'processing_at' => 'datetime',
            'completed_at' => 'datetime',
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
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SimServiceType::class, 'sim_service_type_id');
    }

    /**
     * @return HasOne<SimVisitService, $this>
     */
    public function visitService(): HasOne
    {
        return $this->hasOne(SimVisitService::class);
    }
}
