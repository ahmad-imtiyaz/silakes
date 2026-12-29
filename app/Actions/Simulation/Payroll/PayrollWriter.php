<?php

namespace App\Actions\Simulation\Payroll;

use App\Models\Simulation\SimPayroll;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Payroll\PayrollComputation;

/**
 * Menulis hasil hitung ke daftar gaji: baris lama diganti, total dan pemeriksaan PG-1–PG-4 diperbarui.
 */
final class PayrollWriter
{
    public static function store(SimPayroll $payroll, PayrollComputation $result): void
    {
        $payroll->lines()->delete();

        foreach ($result->lines as $line) {
            $payroll->lines()->create($line);
        }

        $payroll->update([
            ...$result->totals(),
            'checks' => FinanceCheck::toList($result->checks),
            'calculated_at' => now(),
        ]);
    }
}
