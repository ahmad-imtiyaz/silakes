<?php

namespace App\Models\Simulation;

use App\Enums\PurchaseOrderStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pesanan ke pemasok (U-05C). Nomor pesanan dipakai ulang U-05B untuk pencocokan belanja.
 *
 * `is_history` menandai dokumen riwayat dari paket data (PO-H…) yang terjadi sebelum saldo awal
 * kartu stok: hanya bahan evaluasi pemasok, tidak dihitung di anggaran, tidak bisa ditagih atau diterima.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'po_number', 'sim_supplier_id', 'sim_procurement_plan_id', 'sim_stock_location_id', 'status', 'is_history', 'ordered_at', 'expected_at', 'created_by', 'creator_sim_role', 'closed_at', 'close_reason', 'notes'])]
class SimPurchaseOrder extends Model
{
    use BelongsToWorkspace;

    /** @var array<string, mixed> */
    protected $attributes = ['is_history' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PurchaseOrderStatus::class,
            'is_history' => 'boolean',
            'ordered_at' => 'datetime',
            'expected_at' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Hanya pesanan yang dibuat di ruang ini (tanpa dokumen riwayat paket data).
     *
     * @param  Builder<SimPurchaseOrder>  $query
     */
    public function scopeOperational(Builder $query): void
    {
        $query->where('is_history', false);
    }

    /** Nilai pesanan (jumlah × harga). */
    public function total(): float
    {
        return round((float) $this->lines->sum(fn (SimPurchaseOrderLine $line) => $line->quantity * (float) $line->unit_price), 2);
    }

    /**
     * @return BelongsTo<SimSupplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SimSupplier::class, 'sim_supplier_id')->withTrashed();
    }

    /**
     * Rencana kebutuhan yang menjadi dasar pesanan ini (kosong untuk pesanan dari paket data).
     *
     * @return BelongsTo<SimProcurementPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SimProcurementPlan::class, 'sim_procurement_plan_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return HasMany<SimPurchaseOrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimPurchaseOrderLine::class);
    }

    /**
     * @return HasMany<SimGoodsReceipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(SimGoodsReceipt::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
