<?php

namespace App\Simulation\Ledger;

use Carbon\CarbonImmutable;

/**
 * Neraca saldo satu bulan (rancangan 20 bagian C): semua akun yang punya saldo atau mutasi.
 */
final readonly class TrialBalance
{
    /**
     * @param  list<TrialBalanceRow>  $rows
     */
    public function __construct(
        public string $period,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public array $rows,
    ) {}

    public function totalOpeningDebit(): float
    {
        return $this->sum(fn (TrialBalanceRow $row) => $row->openingDebit());
    }

    public function totalOpeningCredit(): float
    {
        return $this->sum(fn (TrialBalanceRow $row) => $row->openingCredit());
    }

    public function totalDebit(): float
    {
        return $this->sum(fn (TrialBalanceRow $row) => $row->debit);
    }

    public function totalCredit(): float
    {
        return $this->sum(fn (TrialBalanceRow $row) => $row->credit);
    }

    public function totalClosingDebit(): float
    {
        return $this->sum(fn (TrialBalanceRow $row) => $row->closingDebit());
    }

    public function totalClosingCredit(): float
    {
        return $this->sum(fn (TrialBalanceRow $row) => $row->closingCredit());
    }

    public function isBalanced(): bool
    {
        return $this->totalClosingDebit() === $this->totalClosingCredit() && $this->totalDebit() === $this->totalCredit();
    }

    /**
     * @param  callable(TrialBalanceRow): float  $value
     */
    private function sum(callable $value): float
    {
        return round(array_sum(array_map($value, $this->rows)), 2);
    }
}
