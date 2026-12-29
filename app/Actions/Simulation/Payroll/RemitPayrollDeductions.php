<?php

namespace App\Actions\Simulation\Payroll;

use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menyetor potongan latihan (iuran + pajak latihan) daftar gaji yang sudah dibayar, satu bukti kas
 * keluar BKK- (simulasi; bukan setoran pajak atau iuran resmi).
 */
class RemitPayrollDeductions
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimPayroll $payroll): SimPayroll
    {
        $this->sim->authorize(SimAbility::ManagePayroll);
        $this->sim->assertInWorkspace($payroll);

        return DB::transaction(function () use ($payroll): SimPayroll {
            $payroll = SimPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if ($payroll->status !== PayrollStatus::Paid) {
                throw new BusinessRuleException("Potongan disetor setelah gaji {$payroll->payroll_number} dibayar.");
            }

            if ($payroll->remittance_number !== null) {
                throw new BusinessRuleException("Potongan daftar gaji {$payroll->payroll_number} sudah disetor dengan {$payroll->remittance_number}.");
            }

            if ($payroll->deductions() <= 0) {
                throw new BusinessRuleException("Daftar gaji {$payroll->payroll_number} tidak punya potongan untuk disetor.");
            }

            $payroll->update([
                'remittance_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'BKK'),
                'remitted_at' => now(),
                'remitted_by' => auth()->id(),
            ]);

            $this->sim->activity->log('payroll_deductions_remitted', "Menyetor potongan gaji {$payroll->payroll_number} dengan {$payroll->remittance_number}: ".rupiah($payroll->deductions()), $payroll, [
                'remittance_number' => $payroll->remittance_number,
                'contribution' => (float) $payroll->total_contribution,
                'tax' => (float) $payroll->total_tax,
            ]);

            return $payroll;
        });
    }
}
