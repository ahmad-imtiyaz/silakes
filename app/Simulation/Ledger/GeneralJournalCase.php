<?php

namespace App\Simulation\Ledger;

use Carbon\CarbonImmutable;

/**
 * Transaksi tanpa dokumen di aplikasi yang harus dicatat dengan jurnal umum (kasus latihan buatan sendiri).
 */
final readonly class GeneralJournalCase
{
    public function __construct(
        public string $key,
        public string $title,
        public string $document,
        public CarbonImmutable $date,
        public float $amount,
        public string $debitCode,
        public string $creditCode,
        public ?string $costCenterCode,
        public string $note,
    ) {}
}
