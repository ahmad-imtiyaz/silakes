<?php

namespace App\Simulation\Quality;

use App\Enums\MeasurementOutcome;
use App\Enums\QualityPeriodType;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Angka Dashboard Mutu ("memantau capaian indikator, tren, dan tindak lanjut yang melewati tenggat",
 * kiriman Bu Arum 30 Des 2026): untuk setiap indikator aktif, rekap periode terakhir yang sudah selesai
 * (bulan lalu / semester lalu), tren 6 periode, dan tanda turun berturut-turut / di bawah target.
 * Bagian insiden, audit, risiko, dan tindak lanjut ditambahkan di langkah 27-4.
 */
class QualityDashboard
{
    public const TREND_PERIODS = 6;

    /**
     * @return Collection<int, IndicatorStatus>
     */
    public function indicators(?CarbonInterface $today = null, bool $activeOnly = true): Collection
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        $indicators = SimQualityIndicator::query()
            ->with(['unit', 'pic', 'measurements.unit'])
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('position')->orderBy('code')
            ->get();

        return $indicators->map(fn (SimQualityIndicator $indicator) => $this->status($indicator, self::lastFinished($indicator->period_type, $today)));
    }

    public function status(SimQualityIndicator $indicator, QualityPeriod $period): IndicatorStatus
    {
        $byPeriod = $indicator->measurements->groupBy(fn (SimQualityMeasurement $m) => $m->period_start->toDateString());

        $trend = array_map(fn (QualityPeriod $p) => [
            'period' => $p,
            'rekap' => IndicatorRekap::from($indicator, $byPeriod->get($p->key(), collect())),
        ], $period->trail(self::TREND_PERIODS));

        return new IndicatorStatus(
            $indicator,
            $period,
            IndicatorRekap::from($indicator, $byPeriod->get($period->key(), collect())),
            $byPeriod->get($period->key(), collect())->values(),
            $trend,
        );
    }

    /** Periode terakhir yang sudah selesai (bulan lalu atau semester lalu). */
    public static function lastFinished(QualityPeriodType $type, ?CarbonInterface $today = null): QualityPeriod
    {
        return QualityPeriod::containing($type, CarbonImmutable::instance($today ?? now()))->previous();
    }

    /**
     * Jumlah indikator per status capaian periode terakhir.
     *
     * @param  Collection<int, IndicatorStatus>  $statuses
     * @return array<string, int>
     */
    public static function tally(Collection $statuses): array
    {
        $counts = array_fill_keys(MeasurementOutcome::values(), 0);
        foreach ($statuses as $status) {
            $counts[$status->rekap->achievement->outcome->value]++;
        }

        return $counts;
    }
}
