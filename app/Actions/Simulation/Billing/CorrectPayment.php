<?php

namespace App\Actions\Simulation\Billing;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimPayment;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi pembayaran yang salah catat. Data lama tidak diubah: dibuat baris baru bernilai negatif
 * yang menunjuk ke pembayaran yang dikoreksi, dengan alasan dan persetujuan Pimpinan (AGENT.md §2.6).
 */
class CorrectPayment
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimPayment $payment, string $reason): SimPayment
    {
        $this->sim->authorize(SimAbility::ApprovePaymentCorrection);
        $this->sim->assertInWorkspace($payment);

        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tuliskan alasan koreksi (minimal 5 huruf).');
        }

        return DB::transaction(function () use ($payment, $reason): SimPayment {
            $payment = SimPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ((float) $payment->amount <= 0 || $payment->corrects_payment_id !== null) {
                throw new BusinessRuleException('Baris koreksi tidak bisa dikoreksi lagi.');
            }

            if ($payment->corrections()->exists()) {
                throw new BusinessRuleException("Pembayaran {$payment->receipt_number} sudah pernah dikoreksi.");
            }

            $bill = SimBill::query()->lockForUpdate()->findOrFail($payment->sim_bill_id);

            $correction = SimPayment::query()->create([
                'sim_bill_id' => $bill->id,
                'receipt_number' => $this->sim->numbers->receiptNumber($this->sim->workspace(), now()),
                'method' => $payment->method,
                'amount' => -1 * (float) $payment->amount,
                'paid_at' => now(),
                'corrects_payment_id' => $payment->id,
                'correction_reason' => $reason,
                'received_by' => auth()->id(),
                'approved_by' => auth()->id(),
            ]);

            $paid = round((float) $bill->paid_amount - (float) $payment->amount, 2);
            $bill->update([
                'paid_amount' => $paid,
                // Mis. pembayaran ganda: setelah satu dikoreksi, sisanya tetap melunasi tagihan.
                'status' => SimBill::settledStatus($paid, (float) $bill->total_amount),
            ]);

            $this->sim->activity->log(
                event: 'payment_corrected',
                description: "Pembayaran {$payment->receipt_number} dikoreksi",
                subject: $correction,
                properties: ['corrected_receipt' => $payment->receipt_number, 'amount' => -1 * (float) $payment->amount],
                reason: $reason,
            );

            return $correction;
        });
    }
}
