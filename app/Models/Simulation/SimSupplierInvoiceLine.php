<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris tagihan pemasok: barang (lewat baris pesanan), jumlah dan harga yang ditagih pemasok.
 */
#[Fillable(['sim_workspace_id', 'sim_supplier_invoice_id', 'sim_purchase_order_line_id', 'quantity', 'unit_price', 'amount'])]
class SimSupplierInvoiceLine extends Model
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
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SimSupplierInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SimSupplierInvoice::class, 'sim_supplier_invoice_id');
    }

    /**
     * @return BelongsTo<SimPurchaseOrderLine, $this>
     */
    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(SimPurchaseOrderLine::class, 'sim_purchase_order_line_id');
    }
}
