<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\MeasurementSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Simulation\Quality\Achievement;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit (penanggung jawab unit) atau Tim Mutu mengisi pembilang & penyebut manual untuk satu unit
 * sumber dan satu periode; sistem menghitung capaian (menu Indikator Mutu, kiriman Bu Arum 30 Des 2026).
 * Indikator otomatis tidak diisi manual: angkanya diambil dari data aplikasi (FetchAutoMeasurement).
 */
class RecordQualityMeasurement
{
    public function __construct(private SimContext $sim, private MeasurementWriter $writer) {}

    /**
     * @param  array<string, mixed>  $data  sim_quality_unit_id, period_start, numerator, denominator, data_complete, note
     */
    public function handle(SimQualityIndicator $indicator, array $data): SimQualityMeasurement
    {
        $this->sim->authorize(SimAbility::RecordQualityMeasurements);
        QualityRules::facility();
        $this->sim->assertInWorkspace($indicator);

        if (! $indicator->is_active) {
            throw new BusinessRuleException("Indikator {$indicator->code} tidak aktif. Minta Tim Mutu mengaktifkannya dulu.");
        }

        if ($indicator->isAuto()) {
            throw new BusinessRuleException("Indikator {$indicator->code} diambil dari data aplikasi. Pakai tombol \"Ambil dari data aplikasi\".");
        }

        $unit = QualityRules::unit($data['sim_quality_unit_id'] ?? $indicator->sim_quality_unit_id);
        $period = QualityPeriod::fromStart($indicator->period_type, HrRules::date($data['period_start'] ?? null, 'Periode'));
        $numerator = QualityRules::amount($data['numerator'] ?? null, 'Pembilang (A)');
        $denominator = QualityRules::amount($data['denominator'] ?? null, 'Penyebut (B)');
        $complete = filter_var($data['data_complete'] ?? false, FILTER_VALIDATE_BOOL);
        $note = HrRules::text($data['note'] ?? null, 1000);

        return DB::transaction(function () use ($indicator, $unit, $period, $numerator, $denominator, $complete, $note): SimQualityMeasurement {
            $measurement = $this->writer->save($indicator, $unit, $period, $numerator, $denominator, $complete, MeasurementSource::Manual, null, $note);

            $this->sim->activity->log('quality_measurement_recorded', "Mengisi pengukuran {$indicator->code} {$unit->name} {$period->label()}: ".Achievement::format($measurement->result === null ? null : (float) $measurement->result, $indicator->unit_label)." ({$measurement->outcome->label()})", $measurement, [
                'numerator' => $numerator,
                'denominator' => $denominator,
                'data_complete' => $complete,
                'outcome' => $measurement->outcome->value,
            ]);

            return $measurement;
        });
    }
}
