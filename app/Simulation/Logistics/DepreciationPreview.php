<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDepreciation;
use App\Models\Simulation\SimDepreciationRun;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Daftar penyusutan satu bulan sebelum ditetapkan (pratinjau di halaman Aset & Penyusutan, dan dasar
 * `PostDepreciation`): setiap aset dengan penyusutan > 0 pada bulan itu, pusat biaya dari lokasinya sekarang.
 * Setelah ditetapkan, angka dibaca dari baris penetapan yang dibekukan.
 */
class DepreciationPreview
{
    /**
     * @return list<array{asset: SimAsset, month_number: int, amount: float, accumulated: float, book_value: float, cost_center_id: ?int}>
     */
    public function lines(CarbonInterface $month): array
    {
        $month = CarbonImmutable::instance($month)->startOfMonth();

        return SimAsset::query()->with(['location.costCenter'])
            ->where('acquired_on', '<', $month->toDateString())
            ->orderBy('asset_number')
            ->get()
            ->map(function (SimAsset $asset) use ($month): ?array {
                $amount = DepreciationSchedule::amountFor($asset, $month);

                if ($amount <= 0) {
                    return null;
                }

                $accumulated = DepreciationSchedule::accumulatedThrough($asset, $month);

                return [
                    'asset' => $asset,
                    'month_number' => DepreciationSchedule::monthNumber($asset, $month),
                    'amount' => $amount,
                    'accumulated' => $accumulated,
                    'book_value' => round((float) $asset->acquisition_cost - $accumulated, 2),
                    'cost_center_id' => $asset->location?->sim_cost_center_id,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /** Penetapan bulan itu, bila sudah ada. */
    public function run(CarbonInterface $month): ?SimDepreciationRun
    {
        return SimDepreciationRun::query()->with(['lines.asset', 'lines.costCenter', 'lines.location'])
            ->whereDate('period', CarbonImmutable::instance($month)->startOfMonth()->toDateString())
            ->first();
    }

    /**
     * Total per pusat biaya dari baris penetapan (kode pusat biaya => jumlah).
     *
     * @return array<string, float>
     */
    public function totalsByCostCenter(SimDepreciationRun $run): array
    {
        return SimAssetDepreciation::query()->with('costCenter:id,code')
            ->where('sim_depreciation_run_id', $run->id)
            ->get()
            ->groupBy(fn (SimAssetDepreciation $line) => $line->costCenter->code ?? '–')
            ->map(fn ($lines) => round((float) $lines->sum('amount'), 2))
            ->sortKeys()
            ->all();
    }
}
