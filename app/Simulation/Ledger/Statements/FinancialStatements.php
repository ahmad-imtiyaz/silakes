<?php

namespace App\Simulation\Ledger\Statements;

use App\Enums\AccountType;
use App\Enums\JournalKind;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournalLine;
use App\Models\Simulation\SimSupplierPayment;
use App\Simulation\Ledger\Ledger;
use App\Simulation\Ledger\TrialBalance;
use App\Simulation\Ledger\TrialBalanceRow;
use Illuminate\Database\Eloquent\Builder;

/**
 * Empat laporan keuangan bulanan dari buku besar (rancangan 20 bagian D): neraca saldo, laba rugi (pendapatan 4.x −
 * beban 5.x, rincian per akun dan pusat biaya), neraca (aset = kewajiban + ekuitas; ekuitas = akun ekuitas + surplus
 * kumulatif sejak saldo awal, tanpa jurnal penutup), dan arus kas metode langsung (baris akun kas & bank menurut
 * jenis dokumen asal; investasi = pembayaran pemasok untuk barang aset).
 */
final class FinancialStatements
{
    private const CASH_GROUPS = [
        'patients' => ['operating', 'Penerimaan pasien di kasir (tunai & non-tunai)'],
        'claims' => ['operating', 'Penerimaan klaim penjamin'],
        'suppliers' => ['operating', 'Pembayaran pemasok (barang & jasa)'],
        'payroll' => ['operating', 'Pembayaran gaji'],
        'deductions' => ['operating', 'Setoran potongan gaji'],
        'general' => ['operating', 'Jurnal umum (kas & bank)'],
        'reversal' => ['operating', 'Jurnal balik'],
        'other' => ['operating', 'Lainnya'],
        'assets' => ['investing', 'Pembelian aset tetap (tagihan pemasok barang aset)'],
    ];

    public function __construct(private Ledger $ledger) {}

    public function for(string $period): StatementSet
    {
        $trial = $this->ledger->trialBalance($period);

        return new StatementSet(
            $period,
            $this->trialBalance($trial),
            $this->income($trial),
            $this->balance($trial),
            $this->cashFlow($trial),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function trialBalance(TrialBalance $trial): array
    {
        return [
            'rows' => array_map(fn (TrialBalanceRow $row) => [
                'code' => $row->account->code, 'name' => $row->account->name,
                'opening' => $row->opening, 'debit' => $row->debit, 'credit' => $row->credit, 'closing' => $row->closing(),
                'closing_debit' => $row->closingDebit(), 'closing_credit' => $row->closingCredit(),
            ], $trial->rows),
            'total_debit' => $trial->totalDebit(),
            'total_credit' => $trial->totalCredit(),
            'total_closing_debit' => $trial->totalClosingDebit(),
            'total_closing_credit' => $trial->totalClosingCredit(),
            'balanced' => $trial->isBalanced(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function income(TrialBalance $trial): array
    {
        $revenue = [];
        $expense = [];

        foreach ($trial->rows as $row) {
            $mutation = round($row->debit - $row->credit, 2);
            if ($mutation === 0.0) {
                continue;
            }

            if ($row->account->type === AccountType::Revenue) {
                $revenue[] = ['code' => $row->account->code, 'name' => $row->account->name, 'amount' => round(-$mutation, 2)];
            } elseif ($row->account->type === AccountType::Expense) {
                $expense[] = ['code' => $row->account->code, 'name' => $row->account->name, 'amount' => $mutation];
            }
        }

        $totalRevenue = round(array_sum(array_column($revenue, 'amount')), 2);
        $totalExpense = round(array_sum(array_column($expense, 'amount')), 2);

        return [
            'revenue' => $revenue,
            'expense' => $expense,
            'total_revenue' => $totalRevenue,
            'total_expense' => $totalExpense,
            'surplus' => round($totalRevenue - $totalExpense, 2),
            'by_cost_center' => $this->byCostCenter($trial),
        ];
    }

    /**
     * @return list<array{code: ?string, name: string, revenue: float, expense: float, surplus: float}>
     */
    private function byCostCenter(TrialBalance $trial): array
    {
        $types = SimAccount::withTrashed()->pluck('type', 'id');
        $rows = $this->postedMonthLines($trial)
            ->selectRaw('sim_journal_lines.sim_account_id as account_id, sim_journal_lines.sim_cost_center_id as center_id, SUM(sim_journal_lines.debit) as debit_total, SUM(sim_journal_lines.credit) as credit_total')
            ->groupBy('sim_journal_lines.sim_account_id', 'sim_journal_lines.sim_cost_center_id')
            ->toBase()
            ->get();

        $centers = [];
        foreach ($rows as $row) {
            $type = $types[(int) $row->account_id] ?? null;
            if (! in_array($type, [AccountType::Revenue, AccountType::Expense], true)) {
                continue;
            }

            $key = (int) ($row->center_id ?? 0);
            $centers[$key] ??= ['revenue' => 0.0, 'expense' => 0.0];
            $net = round((float) $row->debit_total - (float) $row->credit_total, 2);
            $type === AccountType::Revenue ? $centers[$key]['revenue'] += -$net : $centers[$key]['expense'] += $net;
        }

        $names = SimCostCenter::withTrashed()->whereIn('id', array_keys($centers))->get()->keyBy('id');
        $result = [];
        foreach ($centers as $id => $values) {
            $center = $names->get($id);
            $result[] = [
                'code' => $center?->code,
                'name' => $center?->name ?? 'Tanpa pusat biaya',
                'revenue' => round($values['revenue'], 2),
                'expense' => round($values['expense'], 2),
                'surplus' => round($values['revenue'] - $values['expense'], 2),
            ];
        }

        usort($result, fn (array $a, array $b) => strcmp((string) ($a['code'] ?? 'ZZZ'), (string) ($b['code'] ?? 'ZZZ')));

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function balance(TrialBalance $trial): array
    {
        $assets = [];
        $liabilities = [];
        $equity = [];
        $cumulative = 0.0;

        foreach ($trial->rows as $row) {
            $closing = $row->closing();
            $line = ['code' => $row->account->code, 'name' => $row->account->name];

            match ($row->account->type) {
                AccountType::Cash, AccountType::Receivable, AccountType::FixedAsset => $closing !== 0.0 ? $assets[] = [...$line, 'amount' => $closing] : null,
                AccountType::Payable => $closing !== 0.0 ? $liabilities[] = [...$line, 'amount' => round(-$closing, 2)] : null,
                AccountType::Equity => $closing !== 0.0 ? $equity[] = [...$line, 'amount' => round(-$closing, 2)] : null,
                AccountType::Revenue, AccountType::Expense => $cumulative = round($cumulative - $closing, 2),
            };
        }

        $equity[] = ['code' => null, 'name' => 'Surplus/defisit kumulatif sejak saldo awal', 'amount' => $cumulative];
        $totalAssets = round(array_sum(array_column($assets, 'amount')), 2);
        $totalLiabilities = round(array_sum(array_column($liabilities, 'amount')), 2);
        $totalEquity = round(array_sum(array_column($equity, 'amount')), 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'total_liabilities_equity' => round($totalLiabilities + $totalEquity, 2),
            'balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.005,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cashFlow(TrialBalance $trial): array
    {
        $cashAccounts = collect($trial->rows)->filter(fn (TrialBalanceRow $row) => $row->account->type === AccountType::Cash);
        $opening = round((float) $cashAccounts->sum(fn (TrialBalanceRow $row) => $row->opening), 2);
        $closing = round((float) $cashAccounts->sum(fn (TrialBalanceRow $row) => $row->closing()), 2);

        $lines = $this->postedMonthLines($trial)
            ->whereIn('sim_journal_lines.sim_account_id', SimAccount::withTrashed()->where('type', AccountType::Cash->value)->pluck('id'))
            ->select('sim_journal_lines.debit', 'sim_journal_lines.credit', 'sim_journals.kind', 'sim_journals.source_type', 'sim_journals.source_id')
            ->toBase()
            ->get();

        $assetShares = $this->assetShares($lines->where('source_type', JournalSourceType::SupplierPayment->value)->pluck('source_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all());
        $groups = array_fill_keys(array_keys(self::CASH_GROUPS), 0.0);

        foreach ($lines as $line) {
            $amount = round((float) $line->debit - (float) $line->credit, 2);
            $group = match (true) {
                $line->kind === JournalKind::General->value => 'general',
                $line->kind === JournalKind::Reversal->value => 'reversal',
                default => match ($line->source_type) {
                    JournalSourceType::Payment->value => 'patients',
                    JournalSourceType::ClaimPayment->value => 'claims',
                    JournalSourceType::SupplierPayment->value => 'suppliers',
                    JournalSourceType::PayrollPayment->value => 'payroll',
                    JournalSourceType::DeductionRemittance->value => 'deductions',
                    default => 'other',
                },
            };

            if ($group === 'suppliers') {
                $share = $assetShares[(int) $line->source_id] ?? 0.0;
                $invest = round($amount * $share, 2);
                $groups['assets'] += $invest;
                $amount = round($amount - $invest, 2);
            }

            $groups[$group] += $amount;
        }

        $operating = [];
        $investing = [];
        foreach (self::CASH_GROUPS as $key => [$activity, $label]) {
            $value = round($groups[$key], 2);
            if ($value === 0.0 && in_array($key, ['other', 'reversal', 'assets'], true)) {
                continue;
            }
            $activity === 'operating' ? $operating[] = ['key' => $key, 'label' => $label, 'amount' => $value] : $investing[] = ['key' => $key, 'label' => $label, 'amount' => $value];
        }

        $totalOperating = round(array_sum(array_column($operating, 'amount')), 2);
        $totalInvesting = round(array_sum(array_column($investing, 'amount')), 2);
        $net = round($totalOperating + $totalInvesting, 2);

        return [
            'opening' => $opening,
            'operating' => $operating,
            'investing' => $investing,
            'total_operating' => $totalOperating,
            'total_investing' => $totalInvesting,
            'net_change' => $net,
            'closing' => round($opening + $net, 2),
            'balance_sheet_cash' => $closing,
            'matches' => abs(round($opening + $net, 2) - $closing) < 0.005,
        ];
    }

    /**
     * Bagian pembayaran pemasok yang membayar barang aset (nilai baris barang aset ÷ total tagihan).
     *
     * @param  list<int>  $paymentIds
     * @return array<int, float> id pembayaran => porsi 0–1
     */
    private function assetShares(array $paymentIds): array
    {
        if ($paymentIds === []) {
            return [];
        }

        $shares = [];
        foreach (SimSupplierPayment::query()->with('invoice.lines.orderLine.item')->whereIn('id', $paymentIds)->get() as $payment) {
            $lines = $payment->invoice?->lines ?? collect();
            $total = (float) $lines->sum(fn ($line) => (float) $line->amount);
            $asset = (float) $lines->filter(fn ($line) => (bool) $line->orderLine?->item?->is_asset)->sum(fn ($line) => (float) $line->amount);
            $shares[$payment->id] = $total > 0 ? $asset / $total : 0.0;
        }

        return $shares;
    }

    /**
     * Baris jurnal terposting di bulan laporan, tanpa saldo awal.
     *
     * @return Builder<SimJournalLine>
     */
    private function postedMonthLines(TrialBalance $trial)
    {
        return SimJournalLine::query()
            ->join('sim_journals', 'sim_journals.id', '=', 'sim_journal_lines.sim_journal_id')
            ->where('sim_journals.status', JournalStatus::Posted->value)
            ->where('sim_journals.kind', '!=', JournalKind::Opening->value)
            ->whereDate('sim_journals.journal_date', '>=', $trial->start->toDateString())
            ->whereDate('sim_journals.journal_date', '<', $trial->end->toDateString());
    }
}
