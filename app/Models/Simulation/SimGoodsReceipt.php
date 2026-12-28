<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bukti penerimaan barang dari pemasok (dokumen Bu Arum: "Bukti penerimaan dan sisa pesanan").
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'receipt_number', 'sim_purchase_order_id', 'sim_stock_location_id', 'delivery_note', 'received_at', 'received_by', 'receiver_sim_role', 'notes'])]
class SimGoodsReceipt extends Model
{
    use BelongsToWorkspace;

    /** Nilai reference_type di kartu stok untuk dokumen ini. */
    public const REFERENCE = 'goods_receipt';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimPurchaseOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(SimPurchaseOrder::class, 'sim_purchase_order_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return HasMany<SimGoodsReceiptLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimGoodsReceiptLine::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
