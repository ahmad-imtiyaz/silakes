<?php

namespace App\Simulation\Quality;

use App\Enums\MeasurementOutcome;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use Illuminate\Support\Collection;

/**
 * Keadaan satu indikator di Dashboard Mutu: rekap RS periode terakhir yang selesai, rincian per unit
 * sumber, tren 6 periode, dan tanda perlu perhatian.
 */
final readonly class IndicatorStatus
{
    /**
     * @param  Collection<int, SimQualityMeasurement>  $measurements  pengukuran periode itu (semua status)
     * @param  list<array{period: QualityPeriod, rekap: IndicatorRekap}>  $trend
     */
    public function __construct(
        public SimQualityIndicator $indicator,
        public QualityPeriod $period,
        public IndicatorRekap $rekap,
        public Collection $measurements,
        public array $trend,
    ) {}

    public function draftCount(): int
    {
        return $this->measurements->reject(fn (SimQualityMeasurement $m) => $m->isValidated())->count();
    }

    /** Turun tiga periode berturut-turut (setiap periode lebih rendah dari sebelumnya). */
    public function isDeclining(): bool
    {
        $values = array_values(array_filter(array_map(fn (array $point) => $point['rekap']->achievement->result, array_slice($this->trend, -4)), fn (?float $v) => $v !== null));

        if (count($values) < 4) {
            return false;
        }

        return $values[1] < $values[0] && $values[2] < $values[1] && $values[3] < $values[2];
    }

    /** Di bawah target dua periode terakhir berturut-turut. */
    public function isRepeatedlyBelowTarget(): bool
    {
        $last = array_slice($this->trend, -2);

        return count($last) === 2 && collect($last)->every(fn (array $point) => $point['rekap']->achievement->outcome === MeasurementOutcome::NotAchieved);
    }
}
