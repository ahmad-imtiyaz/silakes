<?php

namespace App\Simulation\Ledger;

use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use Carbon\CarbonImmutable;

/**
 * Buku besar satu akun satu bulan: saldo awal, baris mutasi dengan saldo berjalan, saldo akhir.
 */
final readonly class AccountLedger
{
    /**
     * @param  list<AccountLedgerRow>  $rows
     */
    public function __construct(
        public SimAccount $account,
        public ?SimCostCenter $costCenter,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public float $opening,
        public array $rows,
    ) {}

    public function totalDebit(): float
    {
        return round(array_sum(array_map(fn (AccountLedgerRow $row) => (float) $row->line->debit, $this->rows)), 2);
    }

    public function totalCredit(): float
    {
        return round(array_sum(array_map(fn (AccountLedgerRow $row) => (float) $row->line->credit, $this->rows)), 2);
    }

    public function closing(): float
    {
        return round($this->opening + $this->totalDebit() - $this->totalCredit(), 2);
    }
}
