<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\MeasurementSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Simulation\Quality\Achievement;
use App\Simulation\Quality\AutoIndicatorSources;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * "Ambil dari data aplikasi": pembilang & penyebut indikator otomatis dihitung dari data ruang (U-01,
 * U-02, U-05) untuk satu periode, beserta pengenal sumbernya untuk panel Telusuri. Disimpan sebagai
 * draf untuk unit pengelola indikator. Data dianggap lengkap (angka dihitung dari seluruh data aplikasi),
 * jadi penyebut nol = Tidak Berlaku.
 */
class FetchAutoMeasurement
{
    public function __construct(private SimContext $sim, private MeasurementWriter $writer, private AutoIndicatorSources $sources) {}

    public function handle(SimQualityIndicator $indicator, mixed $periodStart): SimQualityMeasurement
    {
        $this->sim->authorize(SimAbility::RecordQualityMeasurements);
        QualityRules::facility();
        $this->sim->assertInWorkspace($indicator);

        if (! $indicator->is_active) {
            throw new BusinessRuleException("Indikator {$indicator->code} tidak aktif. Minta Tim Mutu mengaktifkannya dulu.");
        }

        if (! AutoIndicatorSources::exists($indicator->auto_source)) {
            throw new BusinessRuleException("Indikator {$indicator->code} tidak punya sumber data aplikasi. Isi pembilang dan penyebut secara manual.");
        }

        $period = QualityPeriod::fromStart($indicator->period_type, HrRules::date($periodStart, 'Periode'));

        return DB::transaction(function () use ($indicator, $period): SimQualityMeasurement {
            $auto = $this->sources->compute((string) $indicator->auto_source, $period, $this->sim->workspace());
            $unit = $indicator->unit;

            $measurement = $this->writer->save($indicator, $unit, $period, $auto->numerator(), $auto->denominator(), true, MeasurementSource::Auto, $auto->refs(), null);

            $this->sim->activity->log('quality_measurement_fetched', "Mengambil data aplikasi untuk {$indicator->code} {$period->label()}: {$auto->numerator()}/{$auto->denominator()} = ".Achievement::format($measurement->result === null ? null : (float) $measurement->result, $indicator->unit_label)." ({$measurement->outcome->label()})", $measurement, [
                'numerator' => $auto->numerator(),
                'denominator' => $auto->denominator(),
                'outcome' => $measurement->outcome->value,
            ]);

            return $measurement;
        });
    }
}
