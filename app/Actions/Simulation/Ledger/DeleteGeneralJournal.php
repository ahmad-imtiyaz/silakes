<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJournal;
use App\Simulation\SimContext;

/**
 * Menghapus draf jurnal umum yang belum diajukan (belum bernomor).
 */
class DeleteGeneralJournal
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimJournal $journal): void
    {
        $this->sim->authorize(SimAbility::ManageJournals);
        $this->sim->assertInWorkspace($journal);

        if ($journal->kind !== JournalKind::General || $journal->status !== JournalStatus::Draft) {
            throw new BusinessRuleException("Jurnal {$journal->label()} bukan draf jurnal umum dan tidak bisa dihapus.");
        }

        $description = $journal->description;
        $journal->delete();

        $this->sim->activity->log('general_journal_deleted', "Menghapus draf jurnal umum: {$description}");
    }
}
