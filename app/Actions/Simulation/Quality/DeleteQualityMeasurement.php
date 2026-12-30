<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\MeasurementStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityMeasurement;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Hapus draf pengukuran (salah unit/periode). Pengukuran tervalidasi dan riwayat paket tidak bisa dihapus.
 */
class DeleteQualityMeasurement
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQualityMeasurement $measurement): void
    {
        $this->sim->authorize(SimAbility::RecordQualityMeasurements);
        QualityRules::facility();
        $this->sim->assertInWorkspace($measurement);

        DB::transaction(function () use ($measurement): void {
            $measurement = SimQualityMeasurement::query()->with(['indicator', 'unit'])->lockForUpdate()->findOrFail($measurement->id);

            if ($measurement->status !== MeasurementStatus::Draft || $measurement->is_history) {
                throw new BusinessRuleException('Hanya draf pengukuran yang bisa dihapus.');
            }

            $period = QualityPeriod::fromStart($measurement->indicator->period_type, $measurement->period_start);
            $this->sim->activity->log('quality_measurement_deleted', "Menghapus draf pengukuran {$measurement->indicator->code} {$measurement->unit->name} {$period->label()}", $measurement->indicator);
            $measurement->delete();
        });
    }
}
