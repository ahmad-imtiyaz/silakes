<?php

namespace App\Models\Simulation;

use App\Enums\ClaimFollowUp;
use App\Enums\ClaimResult;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kunjungan di berkas klaim: bagian penjamin saat diajukan, hasil verifikasi tiruan (VK-1–VK-5),
 * tarif paket, jumlah disetujui, selisih, dan tindak lanjut bila tidak dibayar.
 */
#[Fillable(['sim_workspace_id', 'sim_claim_id', 'sim_visit_id', 'sim_bill_id', 'bill_amount', 'guarantor_amount', 'sim_claim_tariff_id',
    'diagnosis_code', 'approved_amount', 'difference', 'result', 'reasons', 'follow_up', 'follow_up_claim_id', 'followed_up_at'])]
class SimClaimItem extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bill_amount' => 'decimal:2',
            'guarantor_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'difference' => 'decimal:2',
            'result' => ClaimResult::class,
            'reasons' => 'array',
            'follow_up' => ClaimFollowUp::class,
            'followed_up_at' => 'datetime',
        ];
    }

    /** Pending atau tidak layak yang belum ditindaklanjuti. */
    public function needsFollowUp(): bool
    {
        return in_array($this->result, [ClaimResult::Pending, ClaimResult::Rejected], true) && $this->follow_up === null;
    }

    /**
     * @return BelongsTo<SimClaim, $this>
     */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(SimClaim::class, 'sim_claim_id');
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /**
     * @return BelongsTo<SimBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(SimBill::class, 'sim_bill_id');
    }

    /**
     * @return BelongsTo<SimClaimTariff, $this>
     */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(SimClaimTariff::class, 'sim_claim_tariff_id');
    }

    /**
     * @return BelongsTo<SimClaim, $this>
     */
    public function followUpClaim(): BelongsTo
    {
        return $this->belongsTo(SimClaim::class, 'follow_up_claim_id');
    }
}
