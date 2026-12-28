<?php

namespace App\Models\Simulation;

use App\Enums\BillAdjustmentStatus;
use App\Enums\BillStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tagihan per kunjungan.
 */
#[Fillable(['sim_workspace_id', 'sim_visit_id', 'bill_number', 'sim_payer_id', 'total_amount', 'paid_amount', 'status', 'finalized_at'])]
class SimBill extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'status' => BillStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /**
     * @return BelongsTo<SimPayer, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(SimPayer::class, 'sim_payer_id');
    }

    /**
     * @return HasMany<SimBillItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SimBillItem::class);
    }

    /**
     * @return HasMany<SimPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SimPayment::class);
    }

    /**
     * Koreksi rincian tagihan (KTG-), termasuk yang masih diajukan atau ditolak.
     *
     * @return HasMany<SimBillAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(SimBillAdjustment::class);
    }

    /**
     * Sisa tagihan = total − sudah dibayar (negatif bila kelebihan bayar).
     */
    public function balance(): float
    {
        return round((float) $this->total_amount - (float) $this->paid_amount, 2);
    }

    /**
     * Total menurut data: jumlah rincian + jumlah koreksi rincian yang disetujui.
     */
    public function computedTotal(): float
    {
        $items = (float) $this->items()->sum('amount');
        $adjustments = (float) $this->adjustments()->where('status', BillAdjustmentStatus::Approved->value)->sum('amount');

        return round($items + $adjustments, 2);
    }

    public function isOverpaid(): bool
    {
        return $this->balance() < 0;
    }

    /**
     * Status tagihan final setelah jumlah dibayar atau total berubah (pembayaran, koreksi
     * pembayaran, koreksi rincian). Kelebihan bayar tetap "Lunas" dan ditandai lewat isOverpaid().
     */
    public static function settledStatus(float $paid, float $total): BillStatus
    {
        if ($paid > 0 && $paid >= $total) {
            return BillStatus::Paid;
        }

        return $paid > 0 ? BillStatus::PartiallyPaid : BillStatus::Final;
    }
}
