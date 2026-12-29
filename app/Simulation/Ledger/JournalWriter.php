<?php

namespace App\Simulation\Ledger;

use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalLine;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;

/**
 * Menyimpan jurnal beserta barisnya setelah memastikan jurnal berpasangan: minimal dua baris, setiap baris
 * hanya di satu sisi dan bernilai positif, akun aktif, dan Σ debit = Σ kredit.
 */
final class JournalWriter
{
    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @param  list<JournalLineDraft>  $lines
     */
    public function assertBalanced(array $lines, string $label = 'Jurnal'): void
    {
        if (count($lines) < 2) {
            throw new BusinessRuleException("{$label} harus punya minimal dua baris (sisi debit dan sisi kredit).");
        }

        $accounts = SimAccount::query()->whereIn('id', array_map(fn (JournalLineDraft $line) => $line->accountId, $lines))->get()->keyBy('id');

        foreach ($lines as $index => $line) {
            $row = $index + 1;

            if ($line->debit < 0 || $line->credit < 0 || ($line->debit > 0) === ($line->credit > 0)) {
                throw new BusinessRuleException("{$label} baris {$row}: isi salah satu sisi saja, debit atau kredit, dengan nilai lebih dari Rp0.");
            }

            $account = $accounts->get($line->accountId);

            if ($account === null || ! $account->is_active) {
                throw new BusinessRuleException("{$label} baris {$row}: akunnya tidak ditemukan atau tidak aktif.");
            }
        }

        $debit = round(array_sum(array_map(fn (JournalLineDraft $line) => $line->debit, $lines)), 2);
        $credit = round(array_sum(array_map(fn (JournalLineDraft $line) => $line->credit, $lines)), 2);

        if ($debit !== $credit) {
            throw new BusinessRuleException("{$label} tidak seimbang: debit ".rupiah($debit).' dan kredit '.rupiah($credit).'.');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<JournalLineDraft>  $lines
     */
    public function create(array $attributes, array $lines): SimJournal
    {
        $journal = SimJournal::query()->create([
            'sim_facility_id' => SimFacility::query()->orderBy('id')->value('id'),
            ...$attributes,
            'total_debit' => round(array_sum(array_map(fn (JournalLineDraft $line) => $line->debit, $lines)), 2),
            'total_credit' => round(array_sum(array_map(fn (JournalLineDraft $line) => $line->credit, $lines)), 2),
        ]);

        $this->writeLines($journal, $lines);

        return $journal;
    }

    /**
     * Mengganti baris jurnal (hanya untuk draf jurnal umum) dan menghitung ulang totalnya.
     *
     * @param  list<JournalLineDraft>  $lines
     */
    public function replaceLines(SimJournal $journal, array $lines): void
    {
        SimJournalLine::query()->where('sim_journal_id', $journal->id)->delete();
        $this->writeLines($journal, $lines);
        $journal->update([
            'total_debit' => round(array_sum(array_map(fn (JournalLineDraft $line) => $line->debit, $lines)), 2),
            'total_credit' => round(array_sum(array_map(fn (JournalLineDraft $line) => $line->credit, $lines)), 2),
        ]);
    }

    public function number(SimWorkspace $workspace): string
    {
        return $this->numbers->financeNumber($workspace, 'JU');
    }

    /**
     * @param  list<JournalLineDraft>  $lines
     */
    private function writeLines(SimJournal $journal, array $lines): void
    {
        foreach (array_values($lines) as $index => $line) {
            $journal->lines()->create([
                'position' => $index + 1,
                'sim_account_id' => $line->accountId,
                'sim_cost_center_id' => $line->costCenterId,
                'debit' => $line->debit,
                'credit' => $line->credit,
                'description' => $line->description,
            ]);
        }
    }
}
