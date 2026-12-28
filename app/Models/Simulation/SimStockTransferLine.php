<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris permintaan: diminta, disetujui (boleh lebih kecil), dan dikirim (satuan dasar).
 */
#[Fillable(['sim_workspace_id', 'sim_stock_transfer_id', 'sim_item_id', 'requested_quantity', 'approved_quantity', 'shipped_quantity'])]
class SimStockTransferLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_quantity' => 'integer',
            'approved_quantity' => 'integer',
            'shipped_quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimStockTransfer, $this>
     */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(SimStockTransfer::class, 'sim_stock_transfer_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }
}
