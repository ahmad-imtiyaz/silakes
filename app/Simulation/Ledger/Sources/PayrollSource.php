<?php

namespace App\Simulation\Ledger\Sources;

use App\Actions\Simulation\Payroll\PayrollPeriod;
use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Enums\PayrollStatus;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Daftar gaji DG- yang disetujui (akhir bulan gaji): Dr Beban pegawai per pusat biaya (gaji & tunjangan + lembur),
 * Cr Utang gaji (neto) + Utang potongan gaji (iuran + pajak latihan).
 */
final class PayrollSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::Payroll;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimPayroll::query()
            ->with('lines')
            ->whereIn('status', [PayrollStatus::Approved->value, PayrollStatus::Paid->value])
            ->orderBy('period')->orderBy('id')
            ->get()
            ->map(fn (SimPayroll $payroll) => new SourceDocument(
                $this->type(),
                $payroll->id,
                $payroll->payroll_number,
                PayrollPeriod::expenseDate($payroll),
                "Daftar gaji {$payroll->payroll_number} bulan {$payroll->period->translatedFormat('F Y')} ({$payroll->employee_count} pegawai)",
                round((float) $payroll->total_gross, 2),
                $payroll,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0
                && ($from === null || $document->date->gte($from))
                && ($to === null || $document->date->lt($to)))
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimPayroll $payroll */
        $payroll = $document->model;
        $expense = $accounts->id(JournalAccountKey::SalaryExpense);
        $groups = new LineGroups;

        foreach ($payroll->lines as $line) {
            foreach ((array) $line->cost_split as $part) {
                $amount = round((float) ($part['salary'] ?? 0) + (float) ($part['overtime'] ?? 0), 2);
                if ($amount > 0) {
                    $groups->debit($expense, $amount, isset($part['cost_center_id']) ? (int) $part['cost_center_id'] : null);
                }
            }
        }

        return $groups
            ->credit($accounts->id(JournalAccountKey::SalaryPayable), (float) $payroll->total_net, null, 'gaji neto')
            ->credit($accounts->id(JournalAccountKey::DeductionPayable), $payroll->deductions(), null, 'iuran & pajak latihan')
            ->drafts($payroll->payroll_number);
    }
}
