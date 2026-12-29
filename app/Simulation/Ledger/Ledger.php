<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalLine;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Buku besar & neraca saldo (rancangan 20 bagian C) dari baris jurnal TERPOSTING saja. Saldo bertanda
 * debit − kredit; tampilan membacanya menurut saldo normal akun. Jurnal saldo awal selalu masuk kolom saldo
 * awal (bukan mutasi), walau tanggalnya hari pertama bulan pertama.
 */
final class Ledger
{
    /**
     * Saldo bertanda per akun pada akhir hari sebelum tanggal itu (jurnal saldo awal yang bertanggal sebelum
     * $end ikut dihitung).
     *
     * @return array<int, float> id akun => saldo bertanda
     */
    public function balancesBefore(CarbonImmutable $end, ?int $costCenterId = null): array
    {
        $rows = $this->postedLines($costCenterId)
            ->where(fn (Builder $query) => $query
                ->whereDate('sim_journals.journal_date', '<', $end->toDateString()))
            ->groupBy('sim_journal_lines.sim_account_id')
            ->selectRaw('sim_journal_lines.sim_account_id as account_id, SUM(sim_journal_lines.debit) as debit_total, SUM(sim_journal_lines.credit) as credit_total')
            ->toBase()
            ->get();

        $balances = [];
        foreach ($rows as $row) {
            $balances[(int) $row->account_id] = round((float) $row->debit_total - (float) $row->credit_total, 2);
        }

        return $balances;
    }

    public function trialBalance(string $period): TrialBalance
    {
        [$start, $end] = $this->range($period);
        $opening = $this->openingBalances($start, $end);

        $mutations = $this->postedLines()
            ->where('sim_journals.kind', '!=', JournalKind::Opening->value)
            ->whereDate('sim_journals.journal_date', '>=', $start->toDateString())
            ->whereDate('sim_journals.journal_date', '<', $end->toDateString())
            ->groupBy('sim_journal_lines.sim_account_id')
            ->selectRaw('sim_journal_lines.sim_account_id as account_id, SUM(sim_journal_lines.debit) as debit_total, SUM(sim_journal_lines.credit) as credit_total')
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => (int) $row->account_id);

        $rows = [];
        foreach (SimAccount::withTrashed()->orderBy('code')->get() as $account) {
            $mutation = $mutations->get($account->id);
            $row = new TrialBalanceRow(
                $account,
                $opening[$account->id] ?? 0.0,
                round((float) ($mutation->debit_total ?? 0), 2),
                round((float) ($mutation->credit_total ?? 0), 2),
            );

            if ($row->opening !== 0.0 || $row->debit !== 0.0 || $row->credit !== 0.0) {
                $rows[] = $row;
            }
        }

        return new TrialBalance($period, $start, $end, $rows);
    }

    public function accountLedger(SimAccount $account, string $period, ?SimCostCenter $costCenter = null): AccountLedger
    {
        [$start, $end] = $this->range($period);
        $opening = $this->openingBalances($start, $end, $costCenter?->id)[$account->id] ?? 0.0;

        $lines = $this->postedLines($costCenter?->id)
            ->where('sim_journal_lines.sim_account_id', $account->id)
            ->where('sim_journals.kind', '!=', JournalKind::Opening->value)
            ->whereDate('sim_journals.journal_date', '>=', $start->toDateString())
            ->whereDate('sim_journals.journal_date', '<', $end->toDateString())
            ->orderBy('sim_journals.journal_date')
            ->orderBy('sim_journals.posted_at')
            ->orderBy('sim_journals.id')
            ->orderBy('sim_journal_lines.position')
            ->select('sim_journal_lines.*')
            ->with(['journal', 'costCenter'])
            ->get();

        $balance = $opening;
        $rows = [];
        foreach ($lines as $line) {
            $balance = round($balance + (float) $line->debit - (float) $line->credit, 2);
            $rows[] = new AccountLedgerRow($line, $line->journal, $balance);
        }

        return new AccountLedger($account, $costCenter, $start, $end, $opening, $rows);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(string $period): array
    {
        if (preg_match('/^\d{4}-\d{2}$/', $period) !== 1) {
            throw new BusinessRuleException('Pilih bulan buku.');
        }

        $start = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();

        return [$start, $start->addMonthNoOverflow()];
    }

    /**
     * Saldo awal bulan: semua jurnal sebelum bulan itu + jurnal saldo awal di dalam bulan itu.
     *
     * @return array<int, float>
     */
    private function openingBalances(CarbonImmutable $start, CarbonImmutable $end, ?int $costCenterId = null): array
    {
        $rows = $this->postedLines($costCenterId)
            ->where(fn (Builder $query) => $query
                ->whereDate('sim_journals.journal_date', '<', $start->toDateString())
                ->orWhere(fn (Builder $opening) => $opening
                    ->where('sim_journals.kind', JournalKind::Opening->value)
                    ->whereDate('sim_journals.journal_date', '<', $end->toDateString())))
            ->groupBy('sim_journal_lines.sim_account_id')
            ->selectRaw('sim_journal_lines.sim_account_id as account_id, SUM(sim_journal_lines.debit) as debit_total, SUM(sim_journal_lines.credit) as credit_total')
            ->toBase()
            ->get();

        $balances = [];
        foreach ($rows as $row) {
            $balances[(int) $row->account_id] = round((float) $row->debit_total - (float) $row->credit_total, 2);
        }

        return $balances;
    }

    /**
     * @return Builder<SimJournalLine>
     */
    private function postedLines(?int $costCenterId = null): Builder
    {
        return SimJournalLine::query()
            ->join('sim_journals', 'sim_journals.id', '=', 'sim_journal_lines.sim_journal_id')
            ->where('sim_journals.status', JournalStatus::Posted->value)
            ->when($costCenterId !== null, fn (Builder $query) => $query->where('sim_journal_lines.sim_cost_center_id', $costCenterId));
    }

    /** Jurnal terposting yang belum dibalik dan bukan jurnal balik/saldo awal (bisa dibalik). */
    public static function reversible(SimJournal $journal): bool
    {
        return $journal->isPosted()
            && $journal->reversed_at === null
            && in_array($journal->kind, [JournalKind::Auto, JournalKind::General], true);
    }
}
