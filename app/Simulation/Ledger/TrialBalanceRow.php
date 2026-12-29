<?php

namespace App\Simulation\Ledger;

use App\Models\Simulation\SimAccount;

/**
 * Satu akun di neraca saldo: saldo awal, mutasi debit/kredit bulan itu, saldo akhir (bertanda debit − kredit).
 */
final readonly class TrialBalanceRow
{
    public function __construct(
        public SimAccount $account,
        public float $opening,
        public float $debit,
        public float $credit,
    ) {}

    public function closing(): float
    {
        return round($this->opening + $this->debit - $this->credit, 2);
    }

    public function openingDebit(): float
    {
        return max(0.0, $this->opening);
    }

    public function openingCredit(): float
    {
        return max(0.0, -$this->opening);
    }

    public function closingDebit(): float
    {
        return max(0.0, $this->closing());
    }

    public function closingCredit(): float
    {
        return max(0.0, -$this->closing());
    }

    /** Saldo akhir menurut saldo normal akun (negatif = saldo berlawanan, perlu diperiksa). */
    public function closingNormal(): float
    {
        return $this->account->normalSide()->present($this->closing());
    }
}
