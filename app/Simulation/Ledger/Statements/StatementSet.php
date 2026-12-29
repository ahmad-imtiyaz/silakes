<?php

namespace App\Simulation\Ledger\Statements;

/**
 * Empat laporan keuangan satu bulan dalam bentuk array (dibekukan apa adanya saat buku ditutup).
 */
final readonly class StatementSet
{
    /**
     * @param  array<string, mixed>  $trialBalance
     * @param  array<string, mixed>  $income
     * @param  array<string, mixed>  $balance
     * @param  array<string, mixed>  $cashFlow
     */
    public function __construct(
        public string $period,
        public array $trialBalance,
        public array $income,
        public array $balance,
        public array $cashFlow,
    ) {}

    public function surplus(): float
    {
        return (float) $this->income['surplus'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'period' => $this->period,
            'trial_balance' => $this->trialBalance,
            'income' => $this->income,
            'balance' => $this->balance,
            'cash_flow' => $this->cashFlow,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['period'] ?? ''),
            (array) ($data['trial_balance'] ?? []),
            (array) ($data['income'] ?? []),
            (array) ($data['balance'] ?? []),
            (array) ($data['cash_flow'] ?? []),
        );
    }
}
