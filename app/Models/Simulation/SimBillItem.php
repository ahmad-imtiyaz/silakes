<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rincian tagihan; satu layanan hanya ditagih sekali.
 */
#[Fillable(['sim_workspace_id', 'sim_bill_id', 'sim_visit_service_id', 'description', 'qty', 'unit_price', 'amount'])]
class SimBillItem extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SimBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(SimBill::class, 'sim_bill_id');
    }

    /**
     * @return BelongsTo<SimVisitService, $this>
     */
    public function visitService(): BelongsTo
    {
        return $this->belongsTo(SimVisitService::class, 'sim_visit_service_id');
    }
}
