<?php

namespace App\Simulation\Payroll;

use App\Simulation\Finance\FinanceCheck;
use Carbon\CarbonImmutable;

/**
 * Hasil hitung daftar gaji satu bulan: baris per pegawai (siap disimpan) dan pemeriksaan PG-1–PG-4.
 */
final readonly class PayrollComputation
{
    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  list<FinanceCheck>  $checks
     */
    public function __construct(
        public CarbonImmutable $period,
        public array $lines,
        public array $checks,
    ) {}

    /**
     * @return array{employee_count: int, total_salary: float, total_overtime: float, total_gross: float, total_contribution: float, total_tax: float, total_net: float}
     */
    public function totals(): array
    {
        $sum = fn (string $key): float => round(array_sum(array_map(fn (array $line) => (float) $line[$key], $this->lines)), 2);

        return [
            'employee_count' => count($this->lines),
            'total_salary' => $sum('salary_amount'),
            'total_overtime' => $sum('overtime'),
            'total_gross' => $sum('gross'),
            'total_contribution' => $sum('contribution'),
            'total_tax' => $sum('tax'),
            'total_net' => $sum('net'),
        ];
    }

    public function blocked(): bool
    {
        foreach ($this->checks as $check) {
            if ($check->blocks()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<FinanceCheck>
     */
    public function blocking(): array
    {
        return array_values(array_filter($this->checks, fn (FinanceCheck $check) => $check->blocks()));
    }
}
