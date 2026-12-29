<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu baris penerimaan: jumlah datang, lolos (masuk stok), ditolak + kondisi, bets, kedaluwarsa.
 *
 * @property CarbonInterface|null $expires_on
 */
#[Fillable(['sim_workspace_id', 'sim_goods_receipt_id', 'sim_purchase_order_line_id', 'sim_item_id', 'delivered_quantity', 'accepted_quantity', 'rejected_quantity', 'condition_note', 'batch_number', 'expires_on', 'unit_cost'])]
class SimGoodsReceiptLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivered_quantity' => 'integer',
            'accepted_quantity' => 'integer',
            'rejected_quantity' => 'integer',
            'expires_on' => 'date',
            'unit_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SimGoodsReceipt, $this>
     */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(SimGoodsReceipt::class, 'sim_goods_receipt_id');
    }

    /**
     * @return BelongsTo<SimPurchaseOrderLine, $this>
     */
    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(SimPurchaseOrderLine::class, 'sim_purchase_order_line_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }

    /**
     * Aset yang terbentuk dari baris ini (barang aset, Tahap 3).
     *
     * @return HasMany<SimAsset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(SimAsset::class, 'sim_goods_receipt_line_id')->orderBy('asset_number');
    }
}
