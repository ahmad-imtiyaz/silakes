<?php

namespace App\Models\Simulation;

use App\Enums\SupplierPaymentMethod;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran tagihan pemasok dengan bukti kas keluar (BKK-). Menjadi realisasi anggaran.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'payment_number', 'sim_supplier_invoice_id', 'amount', 'method', 'reference', 'paid_at', 'paid_by', 'payer_sim_role'])]
class SimSupplierPayment extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => SupplierPaymentMethod::class,
            'paid_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
