<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu barang di rencana kebutuhan, lengkap dengan angka pembentuk rumusnya supaya bisa dihitung ulang.
 */
#[Fillable(['sim_workspace_id', 'sim_procurement_plan_id', 'sim_item_id', 'stock_on_hand', 'consumption', 'unit_proposal', 'in_process', 'lead_time_days', 'reorder_point', 'max_stock', 'min_stock', 'calculated_quantity', 'proposed_quantity', 'adjust_reason', 'unit_price'])]
class SimProcurementPlanLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_on_hand' => 'integer',
            'consumption' => 'integer',
            'unit_proposal' => 'integer',
            'in_process' => 'integer',
            'lead_time_days' => 'integer',
            'reorder_point' => 'integer',
            'max_stock' => 'integer',
            'min_stock' => 'integer',
            'calculated_quantity' => 'integer',
            'proposed_quantity' => 'integer',
        ];
    }

    /** Perkiraan pemakaian = nilai terbesar antara konsumsi bulan lalu dan usulan unit. */
    public function expectedUsage(): int
    {
        return max($this->consumption, $this->unit_proposal);
    }

    /**
     * @return BelongsTo<SimProcurementPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SimProcurementPlan::class, 'sim_procurement_plan_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }
}
