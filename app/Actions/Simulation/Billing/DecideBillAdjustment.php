<?php

namespace App\Actions\Simulation\Billing;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\BillAdjustmentStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan memutuskan koreksi rincian tagihan. Bila disetujui, total tagihan dihitung
 * ulang (rincian + koreksi disetujui) dan statusnya disesuaikan dengan yang sudah dibayar. Bila
 * hasilnya kelebihan bayar, Kasir mengoreksi pembayaran lewat alur koreksi pembayaran Tahap 1.
 */
class DecideBillAdjustment
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimBillAdjustment $adjustment, ?string $note = null): SimBillAdjustment
    {
        return $this->decide($adjustment, BillAdjustmentStatus::Approved, FinanceRules::text($note));
    }

    public function reject(SimBillAdjustment $adjustment, string $reason): SimBillAdjustment
    {
        return $this->decide($adjustment, BillAdjustmentStatus::Rejected, FinanceRules::reason($reason, 'penolakan'));
    }

    private function decide(SimBillAdjustment $adjustment, BillAdjustmentStatus $status, ?string $note): SimBillAdjustment
    {
        $this->sim->authorize(SimAbility::ApproveFinance);
        $this->sim->assertInWorkspace($adjustment);

        return DB::transaction(function () use ($adjustment, $status, $note): SimBillAdjustment {
            $adjustment = SimBillAdjustment::query()->lockForUpdate()->findOrFail($adjustment->id);
            $bill = SimBill::query()->lockForUpdate()->findOrFail($adjustment->sim_bill_id);

            if ($adjustment->status !== BillAdjustmentStatus::Requested) {
                throw new BusinessRuleException("Koreksi {$adjustment->adjustment_number} sudah {$adjustment->status->label()}.");
            }

            $before = (float) $bill->total_amount;
            $adjustment->update([
                'status' => $status,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $approved = $status === BillAdjustmentStatus::Approved;
            if ($approved) {
                $total = $bill->computedTotal();

                if ($total < 0) {
                    throw new BusinessRuleException('Koreksi membuat total tagihan menjadi negatif.');
                }

                $bill->update(['total_amount' => $total, 'status' => SimBill::settledStatus((float) $bill->paid_amount, $total)]);
            }

            $this->sim->activity->log($approved ? 'bill_adjustment_approved' : 'bill_adjustment_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." koreksi rincian {$adjustment->adjustment_number} tagihan {$bill->bill_number}", $adjustment, [
                    'bill' => $bill->bill_number,
                    'amount' => (float) $adjustment->amount,
                    'total_before' => $before,
                    'total_after' => (float) $bill->total_amount,
                    'overpaid' => $bill->isOverpaid(),
                ], $note);

            return $adjustment;
        });
    }
}
