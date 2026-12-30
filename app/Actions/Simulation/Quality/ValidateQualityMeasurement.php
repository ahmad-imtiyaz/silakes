<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementSource;
use App\Enums\MeasurementStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityMeasurement;
use App\Simulation\Quality\Achievement;
use App\Simulation\Quality\AutoIndicatorSources;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tim Mutu memvalidasi hasil hitung ("mahasiswa memvalidasi hasilnya", kiriman Bu Arum 30 Des 2026;
 * "verifikasi periode", dokumen lama). Syarat: periode sudah selesai, data tidak "Belum Ada Data", dan
 * untuk indikator otomatis angkanya masih sama dengan data aplikasi saat ini. Target saat validasi
 * dibekukan bersama angka dan capaiannya.
 */
class ValidateQualityMeasurement
{
    public function __construct(private SimContext $sim, private AutoIndicatorSources $sources) {}

    public function handle(SimQualityMeasurement $measurement, mixed $note = null): SimQualityMeasurement
    {
        $this->sim->authorize(SimAbility::ManageQualityIndicators);
        QualityRules::facility();
        $this->sim->assertInWorkspace($measurement);

        return DB::transaction(function () use ($measurement, $note): SimQualityMeasurement {
            $measurement = SimQualityMeasurement::query()->with(['indicator', 'unit'])->lockForUpdate()->findOrFail($measurement->id);
            $indicator = $measurement->indicator;
            $period = QualityPeriod::fromStart($indicator->period_type, $measurement->period_start);

            if ($measurement->status === MeasurementStatus::Validated) {
                throw new BusinessRuleException('Pengukuran ini sudah divalidasi.');
            }

            if (! $period->isFinished()) {
                throw new BusinessRuleException('Periode '.$period->label().' belum selesai. Validasi dilakukan setelah periode berakhir.');
            }

            $achievement = Achievement::compute(
                $measurement->numerator === null ? null : (float) $measurement->numerator,
                $measurement->denominator === null ? null : (float) $measurement->denominator,
                $measurement->data_complete,
                $indicator->target_operator,
                (float) $indicator->target_value,
                $indicator->factor,
            );

            if ($achievement->outcome === MeasurementOutcome::NoData) {
                throw new BusinessRuleException('Data masih "Belum Ada Data". Lengkapi pembilang dan penyebut, atau tandai data sudah lengkap bila memang tidak ada kasus (Tidak Berlaku).');
            }

            if ($measurement->source === MeasurementSource::Auto && AutoIndicatorSources::exists($indicator->auto_source)) {
                $current = $this->sources->compute((string) $indicator->auto_source, $period, $this->sim->workspace());

                if ($current->numerator() !== (int) $measurement->numerator || $current->denominator() !== (int) $measurement->denominator) {
                    throw new BusinessRuleException("Data aplikasi berubah sejak angka diambil (tersimpan {$this->pair($measurement)}, sekarang {$current->numerator()}/{$current->denominator()}). Ambil ulang dari data aplikasi sebelum memvalidasi.");
                }
            }

            $measurement->fill([
                'target_operator' => $indicator->target_operator,
                'target_value' => $indicator->target_value,
                'factor' => $indicator->factor,
                'result' => $achievement->result,
                'outcome' => $achievement->outcome,
                'status' => MeasurementStatus::Validated,
                'validated_by' => auth()->id(),
                'validator_sim_role' => $this->sim->current->role()?->value,
                'validated_at' => now(),
                'validation_note' => HrRules::text($note, 1000),
                'unvalidated_reason' => null,
            ])->save();

            $this->sim->activity->log('quality_measurement_validated', "Memvalidasi {$indicator->code} {$measurement->unit->name} {$period->label()}: ".Achievement::format($achievement->result, $indicator->unit_label)." ({$achievement->outcome->label()}, target {$indicator->targetText()})", $measurement, [
                'numerator' => (float) $measurement->numerator,
                'denominator' => (float) $measurement->denominator,
                'outcome' => $achievement->outcome->value,
            ]);

            return $measurement;
        });
    }

    private function pair(SimQualityMeasurement $measurement): string
    {
        return (int) $measurement->numerator.'/'.(int) $measurement->denominator;
    }
}
