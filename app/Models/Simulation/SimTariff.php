<?php

namespace App\Models\Simulation;

use App\Enums\BedClass;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarif layanan per penjamin/kelas/periode.
 */
#[Fillable(['sim_workspace_id', 'sim_service_type_id', 'sim_payer_id', 'bed_class', 'amount', 'valid_from', 'valid_to'])]
class SimTariff extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bed_class' => BedClass::class,
            'amount' => 'decimal:2',
            'valid_from' => 'date',
            'valid_to' => 'date',
        ];
    }

    /**
     * @return BelongsTo<SimServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SimServiceType::class, 'sim_service_type_id');
    }

    /**
     * @return BelongsTo<SimPayer, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(SimPayer::class, 'sim_payer_id');
    }
}
