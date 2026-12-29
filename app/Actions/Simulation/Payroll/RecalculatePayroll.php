<?php

namespace App\Actions\Simulation\Payroll;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Payroll\PayrollCalculator;
use App\Simulation\Payroll\PayrollSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Hitung ulang daftar gaji yang masih draf atau dikembalikan (mis. setelah rekap lembur diteruskan atau gaji
 * pokok pegawai dilengkapi). Pengaturan latihan dibaca ulang dari paket.
 */
class RecalculatePayroll
{
    public function __construct(private SimContext $sim, private PayrollCalculator $calculator) {}

    public function handle(SimPayroll $payroll): SimPayroll
    {
        $this->sim->authorize(SimAbility::ManagePayroll);
        $this->sim->assertInWorkspace($payroll);

        return DB::transaction(function () use ($payroll): SimPayroll {
            $payroll = SimPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if (! $payroll->isEditable()) {
                throw new BusinessRuleException("Daftar gaji {$payroll->payroll_number} berstatus {$payroll->status->label()}; angkanya sudah dibekukan.");
            }

            $settings = PayrollSettings::for($this->sim->workspace());
            $before = (float) $payroll->total_net;
            $payroll->update(['settings' => $settings->frozen()]);
            PayrollWriter::store($payroll, $this->calculator->compute($payroll->period->toImmutable(), $settings, $payroll->id));

            $this->sim->activity->log('payroll_recalculated', "Menghitung ulang daftar gaji {$payroll->payroll_number}", $payroll, [
                'net_before' => $before,
                'net_after' => (float) $payroll->total_net,
            ]);

            return $payroll->refresh();
        });
    }
}
