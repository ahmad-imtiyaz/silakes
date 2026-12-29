<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Enums\SupplierPaymentMethod;
use App\Models\Simulation\SimSupplierPayment;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Bukti kas keluar pemasok BKK-: Dr Utang pemasok, Cr Bank (transfer) atau Kas (tunai).
 */
final class SupplierPaymentSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::SupplierPayment;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimSupplierPayment::query()
            ->with('invoice.supplier')
            ->when($from, fn ($query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('paid_at', '<', $to))
            ->orderBy('paid_at')->orderBy('id')
            ->get()
            ->map(fn (SimSupplierPayment $payment) => new SourceDocument(
                $this->type(),
                $payment->id,
                $payment->payment_number,
                CarbonImmutable::instance($payment->paid_at),
                "Bukti kas keluar {$payment->payment_number} untuk tagihan {$payment->invoice?->invoice_number} – {$payment->invoice?->supplier?->name}",
                round((float) $payment->amount, 2),
                $payment,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimSupplierPayment $payment */
        $payment = $document->model;
        $money = $accounts->id($payment->method === SupplierPaymentMethod::Cash ? JournalAccountKey::Cash : JournalAccountKey::Bank);

        return (new LineGroups)
            ->debit($accounts->id(JournalAccountKey::SupplierPayable), $document->amount, null, $payment->invoice?->invoice_number)
            ->credit($money, $document->amount)
            ->drafts($payment->payment_number);
    }
}
