<?php

namespace App\Actions\Simulation\Billing;

use App\Enums\BillStatus;
use App\Enums\PayerType;
use App\Enums\PaymentMethod;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimPayment;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kasir mencatat pembayaran (boleh sebagian) dan menerbitkan kuitansi bernomor.
 * Pasien umum membayar tunai/non-tunai; pasien JKN (tiruan)/asuransi boleh "dijamin penjamin".
 */
class RecordPayment
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimBill $bill, PaymentMethod $method, float $amount): SimPayment
    {
        $this->sim->authorize(SimAbility::RecordPayment);
        $this->sim->assertInWorkspace($bill);

        return DB::transaction(function () use ($bill, $method, $amount): SimPayment {
            $bill = SimBill::query()->with('payer')->lockForUpdate()->findOrFail($bill->id);
            $amount = round($amount, 2);

            if (! in_array($bill->status, [BillStatus::Final, BillStatus::PartiallyPaid], true)) {
                throw new BusinessRuleException($bill->status === BillStatus::Paid
                    ? 'Tagihan ini sudah lunas.'
                    : 'Finalisasi tagihan dulu sebelum menerima pembayaran.');
            }

            if ($amount <= 0) {
                throw new BusinessRuleException('Jumlah pembayaran harus lebih dari nol.');
            }

            if ($amount > $bill->balance()) {
                throw new BusinessRuleException('Jumlah pembayaran melebihi sisa tagihan ('.rupiah($bill->balance()).').');
            }

            if ($method === PaymentMethod::Guarantor && $bill->payer->type === PayerType::SelfPay) {
                throw new BusinessRuleException('Pasien umum membayar sendiri. Pilih Tunai atau Non-tunai.');
            }

            $payment = SimPayment::query()->create([
                'sim_bill_id' => $bill->id,
                'receipt_number' => $this->sim->numbers->receiptNumber($this->sim->workspace(), now()),
                'method' => $method,
                'amount' => $amount,
                'paid_at' => now(),
                'received_by' => auth()->id(),
            ]);

            $paid = round((float) $bill->paid_amount + $amount, 2);
            $bill->update([
                'paid_amount' => $paid,
                'status' => $paid >= (float) $bill->total_amount ? BillStatus::Paid : BillStatus::PartiallyPaid,
            ]);

            $this->sim->activity->log(
                event: 'payment_recorded',
                description: "Pembayaran {$payment->receipt_number} untuk tagihan {$bill->bill_number}",
                subject: $payment,
                properties: ['method' => $method->value, 'amount' => $amount, 'balance' => $bill->balance()],
            );

            return $payment;
        });
    }
}
