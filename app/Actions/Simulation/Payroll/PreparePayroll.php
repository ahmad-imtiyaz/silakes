<?php

namespace App\Actions\Simulation\Payroll;

use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Payroll\PayrollCalculator;
use App\Simulation\Payroll\PayrollSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menyusun daftar gaji DG- untuk satu bulan (draf). Angka langsung dihitung dari data pegawai,
 * mutasi, akhir masa kerja, dan rekap lembur RLB- yang diteruskan; persentase latihan dibekukan.
 */
class PreparePayroll
{
    public function __construct(private SimContext $sim, private PayrollCalculator $calculator) {}

    public function handle(string $period, ?string $notes = null): SimPayroll
    {
        $this->sim->authorize(SimAbility::ManagePayroll);
        $facilityId = PayrollPeriod::facilityId();
        $month = PayrollPeriod::parse($period);

        return DB::transaction(function () use ($month, $notes, $facilityId): SimPayroll {
            $settings = PayrollSettings::for($this->sim->workspace());
            $result = $this->calculator->compute($month, $settings);

            foreach ($result->checks as $check) {
                if ($check->code === 'PG-4' && $check->blocks()) {
                    throw new BusinessRuleException($check->details[0]);
                }
            }

            if ($result->lines === []) {
                throw new BusinessRuleException("Tidak ada pegawai yang digaji pada {$month->translatedFormat('F Y')}.");
            }

            $payroll = SimPayroll::query()->create([
                'sim_facility_id' => $facilityId,
                'payroll_number' => PayrollPeriod::number($month),
                'period' => $month->toDateString(),
                'status' => PayrollStatus::Draft,
                'settings' => $settings->frozen(),
                'notes' => trim((string) $notes) === '' ? null : trim((string) $notes),
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
            ]);

            PayrollWriter::store($payroll, $result);

            $this->sim->activity->log('payroll_prepared', "Menyusun daftar gaji {$payroll->payroll_number} ({$payroll->employee_count} pegawai, neto ".rupiah((float) $payroll->total_net).')', $payroll, [
                'period' => $month->format('Y-m'),
                'employees' => $payroll->employee_count,
                'gross' => (float) $payroll->total_gross,
                'net' => (float) $payroll->total_net,
            ]);

            return $payroll;
        });
    }
}
