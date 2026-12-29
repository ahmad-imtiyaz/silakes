<?php

namespace App\Models\Simulation;

use App\Enums\ClaimKind;
use App\Enums\ClaimStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Berkas klaim KLM- satu penjamin untuk satu bulan pelayanan (reguler atau susulan). Saat diajukan,
 * verifikator tiruan memberi hasil per kunjungan; pembayaran BKM- melunasi piutang penjamin kunjungan layak.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'claim_number', 'sim_payer_id', 'service_month', 'kind', 'status', 'guarantor_amount',
    'approved_amount', 'notes', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'submitted_by', 'verification_reference',
    'receipt_number', 'paid_on', 'payment_recorded_at', 'payment_recorded_by', 'closed_at'])]
class SimClaim extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_month' => 'date',
            'kind' => ClaimKind::class,
            'status' => ClaimStatus::class,
            'guarantor_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'paid_on' => 'date',
            'payment_recorded_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === ClaimStatus::Draft;
    }

    public function isPaid(): bool
    {
        return in_array($this->status, [ClaimStatus::Paid, ClaimStatus::Closed], true) && $this->receipt_number !== null;
    }

    /**
     * @return HasMany<SimClaimItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SimClaimItem::class, 'sim_claim_id');
    }

    /**
     * @return BelongsTo<SimPayer, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(SimPayer::class, 'sim_payer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }
}
