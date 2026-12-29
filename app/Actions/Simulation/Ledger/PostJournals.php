<?php

namespace App\Actions\Simulation\Ledger;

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
 * Bagian Keuangan memposting usulan jurnal yang sudah diperiksa ke buku besar (tafsiran bawaan 7: tanpa
 * persetujuan kedua karena dokumen sumbernya sudah disetujui di modul asal). Nomor JU- diberikan saat diposting;
 * jurnal terposting tidak bisa diubah lagi.
 */
class PostJournals
{
    public function __construct(private SimContext $sim, private JournalWriter $writer) {}

    /**
     * @param  list<int>  $ids
     * @return list<SimJournal>
     */
    public function handle(array $ids): array
    {
        $this->sim->authorize(SimAbility::ManageJournals);

        return DB::transaction(function () use ($ids): array {
            $journals = SimJournal::query()->with('lines')
                ->whereIn('id', $ids)
                ->where('status', JournalStatus::Proposed->value)
                ->orderBy('journal_date')->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($journals->isEmpty()) {
                throw new BusinessRuleException('Pilih usulan jurnal yang akan diposting.');
            }

            $periods = new AccountingPeriods;
            $posted = [];

            foreach ($journals as $journal) {
                $this->writer->assertBalanced($journal->lines->map(fn ($line) => JournalLineDraft::fromLine($line))->all(), "Usulan {$journal->source_number}");
                [$date, $late] = $periods->postingDate($journal->source_date ?? $journal->journal_date);
                $periods->assertNotSubmitted($date);

                $journal->update([
                    'journal_number' => $this->writer->number($this->sim->workspace()),
                    'journal_date' => $date->toDateString(),
                    'period' => $date->format('Y-m'),
                    'is_late' => $late,
                    'status' => JournalStatus::Posted,
                    'posted_by' => auth()->id(),
                    'poster_sim_role' => $this->sim->current->role()?->value,
                    'posted_at' => now(),
                ]);

                $this->sim->activity->log('journal_posted', "Memposting jurnal {$journal->journal_number} dari {$journal->source_number}: ".rupiah((float) $journal->total_debit), $journal, [
                    'journal_number' => $journal->journal_number,
                    'source_type' => $journal->source_type?->value,
                    'source_number' => $journal->source_number,
                    'amount' => (float) $journal->total_debit,
                ]);

                $posted[] = $journal;
            }

            return $posted;
        });
    }
}
