<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Baris pesanan: barang, jumlah (satuan dasar), harga satuan, dan jumlah lolos yang sudah diterima.
 */
#[Fillable(['sim_workspace_id', 'sim_purchase_order_id', 'sim_item_id', 'quantity', 'unit_price', 'received_quantity'])]
class SimPurchaseOrderLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'received_quantity' => 'integer',
        ];
    }

    /** Sisa pesanan = dipesan − lolos yang sudah diterima. */
    public function remaining(): int
    {
        return max(0, $this->quantity - $this->received_quantity);
    }

    /**
     * @return BelongsTo<SimPurchaseOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(SimPurchaseOrder::class, 'sim_purchase_order_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }

    /**
     * @return HasMany<SimGoodsReceiptLine, $this>
     */
    public function receiptLines(): HasMany
    {
        return $this->hasMany(SimGoodsReceiptLine::class);
    }
}
