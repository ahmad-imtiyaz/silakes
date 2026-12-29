<?php

namespace App\Actions\Simulation\Ledger;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJournal;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan memutuskan jurnal umum atau jurnal balik yang diajukan (✅ Keputusan 1 rancangan 20).
 * Disetujui = langsung terposting. Jurnal balik yang disetujui menandai jurnal asal "dibalik" dan membebaskan
 * dokumen sumbernya agar bisa dijurnal ulang. Penolakan wajib beralasan.
 */
class DecideJournal
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimJournal $journal, ?string $note = null): SimJournal
    {
        return $this->decide($journal, true, FinanceRules::text($note));
    }

    public function reject(SimJournal $journal, ?string $note): SimJournal
    {
        return $this->decide($journal, false, FinanceRules::reason($note, 'penolakan'));
    }

    private function decide(SimJournal $journal, bool $approve, ?string $note): SimJournal
    {
        $this->sim->authorize(SimAbility::ApproveJournals);
        $this->sim->assertInWorkspace($journal);

        return DB::transaction(function () use ($journal, $approve, $note): SimJournal {
            $journal = SimJournal::query()->lockForUpdate()->findOrFail($journal->id);

            if (! $journal->kind->needsApproval() || $journal->status !== JournalStatus::Submitted) {
                throw new BusinessRuleException("Jurnal {$journal->label()} tidak sedang menunggu persetujuan.");
            }

            $decision = [
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ];

            if (! $approve) {
                $journal->update([...$decision, 'status' => JournalStatus::Rejected]);
                $this->sim->activity->log('journal_rejected', "Menolak {$journal->kind->label()} {$journal->journal_number}: {$note}", $journal, [
                    'journal_number' => $journal->journal_number,
                    'kind' => $journal->kind->value,
                    'reason' => $note,
                ]);

                return $journal;
            }

            (new AccountingPeriods)->assertOpenDate($journal->journal_date);

            if ($journal->kind === JournalKind::Reversal) {
                $original = SimJournal::query()->lockForUpdate()->findOrFail($journal->reverses_journal_id);

                if (! $original->isPosted() || $original->reversed_at !== null) {
                    throw new BusinessRuleException("Jurnal {$original->label()} sudah dibalik atau tidak terposting.");
                }

                $original->update(['reversed_at' => now(), 'source_key' => null]);
            }

            $journal->update([
                ...$decision,
                'status' => JournalStatus::Posted,
                'posted_by' => auth()->id(),
                'poster_sim_role' => $this->sim->current->role()?->value,
                'posted_at' => now(),
            ]);

            $this->sim->activity->log($journal->kind === JournalKind::Reversal ? 'journal_reversed' : 'general_journal_approved',
                "Menyetujui {$journal->kind->label()} {$journal->journal_number}: ".rupiah((float) $journal->total_debit), $journal, [
                    'journal_number' => $journal->journal_number,
                    'kind' => $journal->kind->value,
                    'amount' => (float) $journal->total_debit,
                    'reverses' => $journal->reverses?->journal_number,
                ]);

            return $journal;
        });
    }
}
