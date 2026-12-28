<?php

namespace App\Simulation\Puskesmas;

use App\Enums\NetworkUnitType;
use App\Enums\VisitStatus;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimReferral;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimVisit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Profil ringkas Puskesmas satu bulan (dokumen Bu Arum U-06: "Susun ringkasan profil wilayah, layanan, dan
 * capaian program"): wilayah & jejaring, kunjungan per poli + rujukan keluar, dan cakupan setiap indikator
 * program yang aktif. Angka layar = cetak = ekspor.
 */
final class ProfileSummary
{
    /**
     * @return array{
     *     month: CarbonImmutable,
     *     facility: ?SimFacility,
     *     regions: list<array{region: SimRegion, networks: array<string, int>}>,
     *     population: int,
     *     households: int,
     *     networks: array<string, int>,
     *     services: list<array{unit: string, visits: int, done: int}>,
     *     visits: int,
     *     referrals: int,
     *     programs: list<CoverageResult>
     * }
     */
    public static function for(CarbonInterface $month): array
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();
        $end = $start->endOfMonth();

        $regions = SimRegion::query()->with(['networkUnits' => fn ($q) => $q->where('is_active', true)])->orderBy('code')->get();
        $networks = [];
        foreach (NetworkUnitType::cases() as $type) {
            $networks[$type->label()] = 0;
        }

        $regionRows = [];
        foreach ($regions as $region) {
            $counts = $region->networkUnits->countBy(fn ($unit) => $unit->type->label())->all();
            foreach ($counts as $label => $count) {
                $networks[$label] = ($networks[$label] ?? 0) + $count;
            }
            $regionRows[] = ['region' => $region, 'networks' => $counts];
        }

        $visits = SimVisit::query()->with('serviceUnit')
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->whereBetween('registered_at', [$start, $end->endOfDay()])
            ->get();

        $services = $visits->groupBy(fn (SimVisit $visit) => $visit->serviceUnit->name ?? '–')
            ->map(fn ($group, $unit) => ['unit' => (string) $unit, 'visits' => $group->count(), 'done' => $group->where('status', VisitStatus::Done)->count()])
            ->sortBy('unit')->all();

        $calculator = app(CoverageCalculator::class);
        $programs = SimProgramIndicator::query()->with('program')->where('is_active', true)
            ->whereHas('program', fn ($q) => $q->where('is_active', true))
            ->orderBy('code')->get()
            ->map(fn (SimProgramIndicator $indicator) => $calculator->calculate($indicator, $start))
            ->all();

        return [
            'month' => $start,
            'facility' => SimFacility::query()->orderBy('id')->first(),
            'regions' => $regionRows,
            'population' => (int) $regions->sum('population'),
            'households' => (int) $regions->sum('households'),
            'networks' => array_filter($networks),
            'services' => array_values($services),
            'visits' => $visits->count(),
            'referrals' => SimReferral::query()->whereHas('visit', fn ($q) => $q->whereBetween('registered_at', [$start, $end->endOfDay()]))->count(),
            'programs' => array_values($programs),
        ];
    }
}
