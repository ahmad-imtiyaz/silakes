<?php

namespace App\Models\Simulation;

use App\Enums\BillAdjustmentStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Koreksi rincian tagihan layanan (KTG-): baris + atau − dengan alasan. Rincian lama tidak diubah;
 * total tagihan = jumlah rincian + jumlah koreksi yang disetujui.
 */
#[Fillable(['sim_workspace_id', 'adjustment_number', 'sim_bill_id', 'sim_bill_item_id', 'description', 'amount', 'reason', 'status', 'requested_by', 'requester_sim_role', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note'])]
class SimBillAdjustment extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => BillAdjustmentStatus::class,
            'decided_at' => 'datetime',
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
     * @return BelongsTo<SimBillItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimBillItem::class, 'sim_bill_item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
