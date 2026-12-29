<?php

namespace App\Actions\Simulation\Payroll;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan membatalkan daftar gaji yang masih draf atau dikembalikan (data tetap tersimpan, bulan itu bisa
 * disusun ulang dengan nomor berikutnya).
 */
class CancelPayroll
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimPayroll $payroll, ?string $reason): SimPayroll
    {
        $this->sim->authorize(SimAbility::ManagePayroll);
        $this->sim->assertInWorkspace($payroll);
        $reason = FinanceRules::reason($reason, 'pembatalan daftar gaji');

        return DB::transaction(function () use ($payroll, $reason): SimPayroll {
            $payroll = SimPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if (! $payroll->isEditable()) {
                throw new BusinessRuleException("Daftar gaji {$payroll->payroll_number} berstatus {$payroll->status->label()} dan tidak bisa dibatalkan.");
            }

            $payroll->update(['status' => PayrollStatus::Cancelled, 'cancelled_at' => now(), 'decision_note' => $reason]);
            $this->sim->activity->log(event: 'payroll_cancelled', description: "Membatalkan daftar gaji {$payroll->payroll_number}", subject: $payroll, reason: $reason);

            return $payroll;
        });
    }
}
