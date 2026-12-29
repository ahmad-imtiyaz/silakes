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
 * Setoran potongan gaji BKK- (tanggal setor): Dr Utang potongan gaji, Cr Bank.
 */
final class DeductionRemittanceSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::DeductionRemittance;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimPayroll::query()
            ->whereNotNull('remittance_number')
            ->whereNotNull('remitted_at')
            ->when($from, fn ($query) => $query->where('remitted_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('remitted_at', '<', $to))
            ->orderBy('remitted_at')->orderBy('id')
            ->get()
            ->map(fn (SimPayroll $payroll) => new SourceDocument(
                $this->type(),
                $payroll->id,
                (string) $payroll->remittance_number,
                CarbonImmutable::instance($payroll->remitted_at),
                "Setoran potongan gaji {$payroll->payroll_number} ({$payroll->remittance_number})",
                $payroll->deductions(),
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
            ->debit($accounts->id(JournalAccountKey::DeductionPayable), $document->amount, null, $payroll->payroll_number)
            ->credit($accounts->id(JournalAccountKey::Bank), $document->amount)
            ->drafts($payroll->remittance_number);
    }
}
