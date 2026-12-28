<?php

namespace App\Models\Simulation;

use App\Enums\SupplierInvoiceStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Tagihan pemasok untuk satu pesanan logistik (dokumen Bu Arum: "Cocokkan pesanan dan penerimaan
 * dari logistik dengan tagihan pemasok. Catat utang, persetujuan pembayaran, dan bukti transaksi").
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'invoice_number', 'supplier_invoice_number', 'sim_supplier_id', 'sim_purchase_order_id', 'invoice_date', 'due_date', 'total_amount', 'status', 'recorded_by', 'recorder_sim_role', 'submitted_at', 'decided_by', 'decided_at', 'decision_note', 'returned_at', 'return_reason', 'notes'])]
class SimSupplierInvoice extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SupplierInvoiceStatus::class,
            'invoice_date' => 'date',
            'due_date' => 'date',
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /** Masih menjadi utang: sudah dicatat, belum dibayar, dan tidak dikembalikan ke pemasok. */
    public function isPayable(): bool
    {
        return in_array($this->status, [SupplierInvoiceStatus::Recorded, SupplierInvoiceStatus::Submitted, SupplierInvoiceStatus::Approved], true);
    }

    /** Lewat jatuh tempo dan belum dibayar. */
    public function isOverdue(): bool
    {
        return $this->isPayable() && $this->due_date->lt(today());
    }

    /**
     * @return HasMany<SimSupplierInvoiceLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimSupplierInvoiceLine::class);
    }

    /**
     * @return HasOne<SimSupplierPayment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(SimSupplierPayment::class);
    }

    /**
     * @return BelongsTo<SimSupplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SimSupplier::class, 'sim_supplier_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimPurchaseOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(SimPurchaseOrder::class, 'sim_purchase_order_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
