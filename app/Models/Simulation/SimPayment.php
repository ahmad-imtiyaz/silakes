<?php

namespace App\Models\Simulation;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pembayaran/kuitansi. Koreksi = baris baru bernilai negatif.
 */
#[Fillable(['sim_workspace_id', 'sim_bill_id', 'receipt_number', 'method', 'amount', 'paid_at', 'corrects_payment_id', 'correction_reason', 'received_by', 'approved_by'])]
class SimPayment extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(SimBill::class, 'sim_bill_id');
    }

    /**
     * @return BelongsTo<SimPayment, $this>
     */
    public function correctedPayment(): BelongsTo
    {
        return $this->belongsTo(SimPayment::class, 'corrects_payment_id');
    }

    /**
     * @return HasMany<SimPayment, $this>
     */
    public function corrections(): HasMany
    {
        return $this->hasMany(SimPayment::class, 'corrects_payment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
