<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\MeasurementStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityMeasurement;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tim Mutu membuka validasi beralasan agar pengukuran bisa dikoreksi (angka lama tetap tercatat di jejak).
 */
class UnvalidateQualityMeasurement
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQualityMeasurement $measurement, mixed $reason): SimQualityMeasurement
    {
        $this->sim->authorize(SimAbility::ManageQualityIndicators);
        QualityRules::facility();
        $this->sim->assertInWorkspace($measurement);
        $reason = HrRules::reason($reason, 'membuka validasi');

        return DB::transaction(function () use ($measurement, $reason): SimQualityMeasurement {
            $measurement = SimQualityMeasurement::query()->with(['indicator', 'unit'])->lockForUpdate()->findOrFail($measurement->id);

            if ($measurement->status !== MeasurementStatus::Validated) {
                throw new BusinessRuleException('Pengukuran ini belum divalidasi.');
            }

            $measurement->fill([
                'status' => MeasurementStatus::Draft,
                'validated_by' => null,
                'validator_sim_role' => null,
                'validated_at' => null,
                'unvalidated_reason' => $reason,
            ])->save();

            $period = QualityPeriod::fromStart($measurement->indicator->period_type, $measurement->period_start);
            $this->sim->activity->log('quality_measurement_unvalidated', "Membuka validasi {$measurement->indicator->code} {$measurement->unit->name} {$period->label()}", $measurement, [
                'numerator' => (float) $measurement->numerator,
                'denominator' => (float) $measurement->denominator,
            ], $reason);

            return $measurement;
        });
    }
}
