<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu bets di opname: saldo sistem saat opname dibuat, hitungan fisik, alasan selisih, saldo setelah koreksi.
 */
#[Fillable(['sim_workspace_id', 'sim_stock_opname_id', 'sim_stock_batch_id', 'sim_item_id', 'system_quantity', 'physical_quantity', 'difference_reason', 'quantity_after'])]
class SimStockOpnameLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'system_quantity' => 'integer',
            'physical_quantity' => 'integer',
            'quantity_after' => 'integer',
        ];
    }

    /** Selisih = fisik − sistem (null bila belum dihitung). */
    public function difference(): ?int
    {
        return $this->physical_quantity === null ? null : $this->physical_quantity - $this->system_quantity;
    }

    /**
     * @return BelongsTo<SimStockOpname, $this>
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(SimStockOpname::class, 'sim_stock_opname_id');
    }

    /**
     * @return BelongsTo<SimStockBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(SimStockBatch::class, 'sim_stock_batch_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }
}
