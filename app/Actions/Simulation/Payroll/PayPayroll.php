<?php

namespace App\Actions\Simulation\Payroll;

use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan membayar gaji neto daftar gaji yang disetujui lewat bank (simulasi), satu bukti kas keluar BKK-.
 */
class PayPayroll
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimPayroll $payroll): SimPayroll
    {
        $this->sim->authorize(SimAbility::ManagePayroll);
        $this->sim->assertInWorkspace($payroll);

        return DB::transaction(function () use ($payroll): SimPayroll {
            $payroll = SimPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if ($payroll->status !== PayrollStatus::Approved) {
                throw new BusinessRuleException("Daftar gaji {$payroll->payroll_number} berstatus {$payroll->status->label()}; hanya daftar gaji yang disetujui yang bisa dibayar.");
            }

            $payroll->update([
                'status' => PayrollStatus::Paid,
                'payment_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'BKK'),
                'paid_at' => now(),
                'paid_by' => auth()->id(),
            ]);

            $this->sim->activity->log('payroll_paid', "Membayar gaji {$payroll->payroll_number} dengan {$payroll->payment_number}: ".rupiah((float) $payroll->total_net), $payroll, [
                'payment_number' => $payroll->payment_number,
                'amount' => (float) $payroll->total_net,
            ]);

            return $payroll;
        });
    }
}
