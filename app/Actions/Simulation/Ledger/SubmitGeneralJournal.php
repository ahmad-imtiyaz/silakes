<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJournal;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\JournalLineDraft;
use App\Simulation\Ledger\JournalWriter;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengajukan draf jurnal umum ke Pemberi Persetujuan; nomor JU- diberikan saat ini.
 */
class SubmitGeneralJournal
{
    public function __construct(private SimContext $sim, private JournalWriter $writer) {}

    public function handle(SimJournal $journal): SimJournal
    {
        $this->sim->authorize(SimAbility::ManageJournals);
        $this->sim->assertInWorkspace($journal);

        return DB::transaction(function () use ($journal): SimJournal {
            $journal = SimJournal::query()->with('lines')->lockForUpdate()->findOrFail($journal->id);

            if ($journal->kind !== JournalKind::General || $journal->status !== JournalStatus::Draft) {
                throw new BusinessRuleException("Jurnal {$journal->label()} bukan draf jurnal umum.");
            }

            (new AccountingPeriods)->assertOpenDate($journal->journal_date);
            $this->writer->assertBalanced($journal->lines->map(fn ($line) => JournalLineDraft::fromLine($line))->all(), 'Jurnal umum');

            $journal->update([
                'journal_number' => $this->writer->number($this->sim->workspace()),
                'status' => JournalStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $this->sim->activity->log('general_journal_submitted', "Mengajukan jurnal umum {$journal->journal_number}: ".rupiah((float) $journal->total_debit), $journal, [
                'journal_number' => $journal->journal_number,
                'amount' => (float) $journal->total_debit,
            ]);

            return $journal;
        });
    }
}
