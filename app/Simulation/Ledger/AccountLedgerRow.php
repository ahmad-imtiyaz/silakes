<?php

namespace App\Simulation\Ledger;

use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalLine;

/**
 * Satu baris buku besar: baris jurnal terposting beserta saldo berjalan (bertanda debit − kredit).
 */
final readonly class AccountLedgerRow
{
    public function __construct(
        public SimJournalLine $line,
        public SimJournal $journal,
        public float $balance,
    ) {}
}
