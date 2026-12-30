<?php

namespace App\Simulation\Quality;

use App\Enums\MeasurementOutcome;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use Illuminate\Support\Collection;

/**
 * Rekap RS satu indikator untuk satu periode (lembar Cara Pakai: ΣA ÷ ΣB dari pengukuran unit yang
 * memenuhi kriteria, dengan pencegahan duplikasi). Hanya pengukuran tervalidasi yang dihitung.
 */
final readonly class IndicatorRekap
{
    public function __construct(
        public ?float $numerator,
        public ?float $denominator,
        public Achievement $achievement,
        public int $validatedUnits,
    ) {}

    /**
     * @param  Collection<int, SimQualityMeasurement>  $measurements  pengukuran satu periode
     */
    public static function from(SimQualityIndicator $indicator, Collection $measurements): self
    {
        $validated = $measurements->filter(fn (SimQualityMeasurement $m) => $m->isValidated());

        if ($validated->isEmpty()) {
            return new self(null, null, new Achievement(null, MeasurementOutcome::NoData), 0);
        }

        $first = $validated->first();
        $numerator = (float) $validated->sum(fn (SimQualityMeasurement $m) => (float) $m->numerator);
        $denominator = (float) $validated->sum(fn (SimQualityMeasurement $m) => (float) $m->denominator);

        return new self(
            $numerator,
            $denominator,
            Achievement::compute($numerator, $denominator, true, $first->target_operator, (float) $first->target_value, $first->factor ?: $indicator->factor),
            $validated->count(),
        );
    }
}
