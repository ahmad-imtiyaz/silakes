<?php

namespace App\Actions\Simulation\Claims;

use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\ClaimFollowUp;
use App\Enums\ClaimResult;
use App\Enums\PaymentMethod;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimPayment;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kunjungan klaim yang tidak layak dialihkan ke tanggungan pasien lewat koreksi pembayaran jaminan yang sudah ada
 * (oleh Pemberi Persetujuan/Pimpinan, alasan otomatis menyebut nomor klaim), sehingga piutang pindah dari
 * penjamin ke pasien.
 */
class TransferClaimItemToPatient
{
    public function __construct(private SimContext $sim, private CorrectPayment $correct) {}

    public function handle(SimClaimItem $item, ?string $note = null): SimClaimItem
    {
        $this->sim->authorize(SimAbility::ApprovePaymentCorrection);
        $this->sim->assertInWorkspace($item);

        return DB::transaction(function () use ($item, $note): SimClaimItem {
            $item = SimClaimItem::query()->with(['claim', 'visit', 'bill.payments'])->lockForUpdate()->findOrFail($item->id);
            $claim = $item->claim;

            if ($claim === null || $claim->isDraft() || $item->result !== ClaimResult::Rejected) {
                throw new BusinessRuleException('Hanya kunjungan dengan hasil verifikasi tidak layak yang dialihkan ke tanggungan pasien.');
            }

            if ($item->follow_up !== null) {
                throw new BusinessRuleException("Kunjungan {$item->visit?->visit_number} sudah ditindaklanjuti ({$item->follow_up->label()}).");
            }

            $payments = $item->bill->payments
                ->filter(fn (SimPayment $payment) => $payment->method === PaymentMethod::Guarantor && (float) $payment->amount > 0 && $payment->corrects_payment_id === null)
                ->filter(fn (SimPayment $payment) => ! $payment->corrections()->exists())
                ->values();

            if ($payments->isEmpty()) {
                throw new BusinessRuleException("Tagihan {$item->bill->bill_number} tidak punya pembayaran jaminan yang bisa dikoreksi.");
            }

            $codes = implode(', ', array_column(array_filter((array) $item->reasons, fn ($reason) => ! ($reason['passed'] ?? true)), 'code'));
            $reason = "Klaim {$claim->claim_number} tidak layak ({$codes}): dialihkan ke tanggungan pasien.";
            if (($extra = FinanceRules::text($note)) !== null) {
                $reason .= " {$extra}";
            }

            foreach ($payments as $payment) {
                $this->correct->handle($payment, $reason);
            }

            $item->update(['follow_up' => ClaimFollowUp::TransferredToPatient, 'followed_up_at' => now()]);

            $this->sim->activity->log(
                event: 'claim_transferred_to_patient',
                description: "Mengalihkan kunjungan {$item->visit?->visit_number} (klaim {$claim->claim_number}) ke tanggungan pasien",
                subject: $item,
                properties: ['claim' => $claim->claim_number, 'amount' => (float) $item->guarantor_amount],
                reason: $reason,
            );

            ClaimStatusRefresher::refresh($claim);

            return $item;
        });
    }
}
