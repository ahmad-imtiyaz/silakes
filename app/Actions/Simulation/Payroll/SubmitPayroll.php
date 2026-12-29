<?php

namespace App\Actions\Simulation\Payroll;

use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Payroll\PayrollCalculator;
use App\Simulation\Payroll\PayrollSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengajukan daftar gaji ke Pemberi Persetujuan. Angka dihitung ulang sekali lagi, lalu dibekukan;
 * pemeriksaan blok (PG-2, PG-4) harus lolos. Peringatan PG-1 (lembur belum diteruskan) tidak menahan pengajuan.
 */
class SubmitPayroll
{
    public function __construct(private SimContext $sim, private PayrollCalculator $calculator) {}

    public function handle(SimPayroll $payroll): SimPayroll
    {
        $this->sim->authorize(SimAbility::ManagePayroll);
        $this->sim->assertInWorkspace($payroll);

        return DB::transaction(function () use ($payroll): SimPayroll {
            $payroll = SimPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if (! $payroll->isEditable()) {
                throw new BusinessRuleException("Daftar gaji {$payroll->payroll_number} berstatus {$payroll->status->label()} dan tidak bisa diajukan lagi.");
            }

            $settings = PayrollSettings::for($this->sim->workspace());
            $payroll->update(['settings' => $settings->frozen()]);
            $result = $this->calculator->compute($payroll->period->toImmutable(), $settings, $payroll->id);
            PayrollWriter::store($payroll, $result);

            if ($result->blocked()) {
                $first = $result->blocking()[0];
                throw new BusinessRuleException("{$first->code} {$first->title}: ".implode(' ', array_slice($first->details, 0, 3)));
            }

            if ($result->lines === []) {
                throw new BusinessRuleException('Daftar gaji tanpa pegawai tidak bisa diajukan.');
            }

            $payroll->update(['status' => PayrollStatus::Submitted, 'submitted_at' => now(), 'decision_note' => null]);

            $warnings = array_values(array_map(fn (FinanceCheck $check) => $check->code, array_filter($result->checks, fn (FinanceCheck $check) => $check->warns())));
            $this->sim->activity->log('payroll_submitted', "Mengajukan daftar gaji {$payroll->payroll_number} (neto ".rupiah((float) $payroll->total_net).')', $payroll, [
                'employees' => $payroll->employee_count,
                'gross' => (float) $payroll->total_gross,
                'net' => (float) $payroll->total_net,
                'warnings' => $warnings,
            ]);

            return $payroll;
        });
    }
}
