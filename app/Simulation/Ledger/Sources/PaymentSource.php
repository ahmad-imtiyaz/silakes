<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Enums\PaymentMethod;
use App\Models\Simulation\SimPayment;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Kuitansi kasir (tafsiran bawaan 5): tunai → Kas, non-tunai → Bank, cara penjamin → Piutang penjamin, semuanya
 * melawan Piutang pasien. Koreksi pembayaran (baris negatif) membalik sisi jurnal kuitansi asalnya.
 */
final class PaymentSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::Payment;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimPayment::query()
            ->with(['bill', 'correctedPayment'])
            ->where('amount', '!=', 0)
            ->when($from, fn ($query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('paid_at', '<', $to))
            ->orderBy('paid_at')->orderBy('id')
            ->get()
            ->map(function (SimPayment $payment): SourceDocument {
                $correction = $payment->corrects_payment_id !== null;
                $receipt = $correction ? ($payment->correctedPayment?->receipt_number ?? '') : $payment->receipt_number;

                return new SourceDocument(
                    $this->type(),
                    $payment->id,
                    $payment->receipt_number,
                    CarbonImmutable::instance($payment->paid_at),
                    ($correction ? "Koreksi kuitansi {$receipt}" : "Kuitansi {$payment->receipt_number}")." ({$payment->method->label()}) tagihan {$payment->bill?->bill_number}",
                    round((float) $payment->amount, 2),
                    $payment,
                );
            })
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimPayment $payment */
        $payment = $document->model;
        $money = $accounts->id(match ($payment->method) {
            PaymentMethod::Cash => JournalAccountKey::Cash,
            PaymentMethod::NonCash => JournalAccountKey::Bank,
            PaymentMethod::Guarantor => JournalAccountKey::PayerReceivable,
        });
        $receivable = $accounts->id(JournalAccountKey::PatientReceivable);
        $amount = abs($document->amount);

        $groups = $document->amount > 0
            ? (new LineGroups)->debit($money, $amount)->credit($receivable, $amount)
            : (new LineGroups)->debit($receivable, $amount)->credit($money, $amount);

        return $groups->drafts($payment->receipt_number);
    }
}
