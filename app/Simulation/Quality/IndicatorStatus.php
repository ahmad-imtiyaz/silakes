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

    /**
     * Titik tren yang sudah punya angka tervalidasi (periode tanpa angka dilewati, mis. bulan lalu yang
     * belum divalidasi), urut lama → baru.
     *
     * @return list<array{period: QualityPeriod, rekap: IndicatorRekap}>
     */
    public function measuredTrend(): array
    {
        return array_values(array_filter($this->trend, fn (array $point) => $point['rekap']->achievement->result !== null));
    }

    /** Capaian tervalidasi terakhir dalam rentang tren (untuk ditampilkan bila periode dinilai belum ada angka). */
    public function lastMeasured(): ?array
    {
        $points = $this->measuredTrend();

        return $points === [] ? null : $points[count($points) - 1];
    }

    /** Turun tiga kali berturut-turut pada empat angka tervalidasi terakhir. */
    public function isDeclining(): bool
    {
        $values = array_map(fn (array $point) => $point['rekap']->achievement->result, array_slice($this->measuredTrend(), -4));

        if (count($values) < 4) {
            return false;
        }

        return $values[1] < $values[0] && $values[2] < $values[1] && $values[3] < $values[2];
    }

    /** Dua angka tervalidasi terakhir sama-sama di bawah target. */
    public function isRepeatedlyBelowTarget(): bool
    {
        $last = array_slice($this->measuredTrend(), -2);

        return count($last) === 2 && collect($last)->every(fn (array $point) => $point['rekap']->achievement->outcome === MeasurementOutcome::NotAchieved);
    }
}
