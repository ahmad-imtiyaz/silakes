<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDepreciation;
use App\Models\Simulation\SimDepreciationRun;
use App\Simulation\Logistics\DepreciationPreview;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menetapkan penyusutan aset satu bulan (`PSY-2026-11`, rancangan 18 bagian E): hanya bulan yang
 * sudah lewat, satu kali per bulan. Baris per aset dibekukan: penyusutan bulan itu, akumulasi, nilai buku, dan
 * pusat biaya dari lokasi aset saat ditetapkan (pemasangan lokasi → pusat biaya U-05B). Penetapan inilah yang
 * ditarik lembar biaya U-05B (dan nanti jurnal di Langkah 24).
 */
class PostDepreciation
{
    public function __construct(private SimContext $sim, private DepreciationPreview $preview) {}

    public function handle(string $period): SimDepreciationRun
    {
        $this->sim->authorize(SimAbility::PostDepreciation);

        try {
            $month = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();
        } catch (InvalidFormatException) {
            throw new BusinessRuleException('Pilih bulan penyusutan.');
        }

        if ($month->greaterThanOrEqualTo(CarbonImmutable::now()->startOfMonth())) {
            throw new BusinessRuleException('Penyusutan hanya ditetapkan untuk bulan yang sudah lewat, bukan bulan berjalan.');
        }

        return DB::transaction(function () use ($month): SimDepreciationRun {
            SimAsset::query()->lockForUpdate()->get(['id']);

            if (SimDepreciationRun::query()->whereDate('period', $month->toDateString())->exists()) {
                throw new BusinessRuleException("Penyusutan {$month->translatedFormat('F Y')} sudah ditetapkan.");
            }

            $lines = $this->preview->lines($month);

            if ($lines === []) {
                throw new BusinessRuleException("Tidak ada aset yang disusutkan pada {$month->translatedFormat('F Y')}.");
            }

            $total = round(array_sum(array_column($lines, 'amount')), 2);
            $run = SimDepreciationRun::query()->create([
                'sim_facility_id' => $lines[0]['asset']->sim_facility_id,
                'run_number' => 'PSY-'.$month->format('Y-m'),
                'period' => $month->toDateString(),
                'total' => $total,
                'asset_count' => count($lines),
                'posted_at' => now(),
                'posted_by' => auth()->id(),
                'poster_sim_role' => $this->sim->current->role()?->value,
            ]);

            foreach ($lines as $line) {
                SimAssetDepreciation::query()->create([
                    'sim_depreciation_run_id' => $run->id,
                    'sim_asset_id' => $line['asset']->id,
                    'sim_stock_location_id' => $line['asset']->sim_stock_location_id,
                    'sim_cost_center_id' => $line['cost_center_id'],
                    'month_number' => $line['month_number'],
                    'amount' => $line['amount'],
                    'accumulated' => $line['accumulated'],
                    'book_value' => $line['book_value'],
                ]);
            }

            $this->sim->activity->log('depreciation_posted', "Menetapkan penyusutan aset {$month->translatedFormat('F Y')} ({$run->run_number}): ".rupiah($total), $run, [
                'period' => $month->format('Y-m'),
                'total' => $total,
                'assets' => count($lines),
            ]);

            return $run;
        });
    }
}
