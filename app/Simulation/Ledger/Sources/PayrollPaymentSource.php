<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Pembayaran gaji neto BKK- (tanggal bayar): Dr Utang gaji, Cr Bank.
 */
final class PayrollPaymentSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::PayrollPayment;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimPayroll::query()
            ->whereNotNull('payment_number')
            ->whereNotNull('paid_at')
            ->when($from, fn ($query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('paid_at', '<', $to))
            ->orderBy('paid_at')->orderBy('id')
            ->get()
            ->map(fn (SimPayroll $payroll) => new SourceDocument(
                $this->type(),
                $payroll->id,
                (string) $payroll->payment_number,
                CarbonImmutable::instance($payroll->paid_at),
                "Pembayaran gaji {$payroll->payroll_number} ({$payroll->payment_number})",
                round((float) $payroll->total_net, 2),
                $payroll,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimPayroll $payroll */
        $payroll = $document->model;

        return (new LineGroups)
            ->debit($accounts->id(JournalAccountKey::SalaryPayable), $document->amount, null, $payroll->payroll_number)
            ->credit($accounts->id(JournalAccountKey::Bank), $document->amount)
            ->drafts($payroll->payment_number);
    }
}
