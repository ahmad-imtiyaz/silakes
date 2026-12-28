<?php

namespace App\Simulation\Finance;

/**
 * Ringkasan anggaran satu tahun: baris pusat biaya × akun dan jumlah keseluruhannya.
 */
final readonly class BudgetSummary
{
    /**
     * @param  list<BudgetRow>  $rows
     */
    public function __construct(public int $year, public array $rows) {}

    public function ceiling(): float
    {
        return $this->sum(fn (BudgetRow $row) => $row->ceiling);
    }

    public function commitment(): float
    {
        return $this->sum(fn (BudgetRow $row) => $row->commitment);
    }

    public function realization(): float
    {
        return $this->sum(fn (BudgetRow $row) => $row->realization);
    }

    public function remaining(): float
    {
        return round($this->ceiling() - $this->commitment() - $this->realization(), 2);
    }

    /** Baris untuk satu pusat biaya + akun (berdasarkan kode), bila ada. */
    public function row(string $costCenterCode, string $accountCode): ?BudgetRow
    {
        foreach ($this->rows as $row) {
            if ($row->costCenter?->code === $costCenterCode && $row->account?->code === $accountCode) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param  callable(BudgetRow): float  $value
     */
    private function sum(callable $value): float
    {
        return round(array_sum(array_map($value, $this->rows)), 2);
    }
}
