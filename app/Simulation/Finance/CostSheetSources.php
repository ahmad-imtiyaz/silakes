<?php

namespace App\Simulation\Finance;

use App\Enums\StockMovementType;
use App\Enums\VisitServiceStatus;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimVisitService;
use App\Simulation\Hr\OvertimeRecapBuilder;
use Carbon\CarbonInterface;

/**
 * Angka yang bisa ditarik ke lembar biaya dari modul lain:
 * - volume layanan = jumlah (qty) layanan jenis itu yang selesai pada periode (U-01);
 * - pemakaian barang = Σ jumlah × harga bets transaksi pemakaian di lokasi stok milik pusat biaya (U-05C);
 * - lembur disetujui = Σ rincian pusat biaya pada rekap lembur (RLB-) yang diteruskan untuk bulan itu (U-05A).
 */
class CostSheetSources
{
    public function __construct(private OvertimeRecapBuilder $overtime) {}

    public function serviceVolume(SimServiceType $type, CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) round((float) SimVisitService::query()
            ->where('sim_service_type_id', $type->id)
            ->where('status', VisitServiceStatus::Done->value)
            ->whereBetween('performed_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->sum('qty'));
    }

    public function stockUsage(SimCostCenter $center, CarbonInterface $start, CarbonInterface $end): StockUsageCost
    {
        $locations = SimStockLocation::query()->where('sim_cost_center_id', $center->id)->orderBy('id')->get(['id', 'name']);

        $movements = SimStockMovement::query()
            ->whereIn('sim_stock_location_id', $locations->pluck('id'))
            ->where('type', StockMovementType::Usage->value)
            ->whereBetween('moved_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->get(['quantity', 'unit_cost', 'reference_number']);

        $amount = 0.0;
        foreach ($movements as $movement) {
            $amount += -1 * $movement->quantity * (float) $movement->unit_cost;
        }

        $numbers = $movements->pluck('reference_number')->filter()->unique()->sort()->values()->all();

        return new StockUsageCost(
            round($amount, 2),
            array_values(array_map(strval(...), $numbers)),
            array_values($locations->pluck('name')->map(fn ($name) => (string) $name)->all()),
        );
    }

    /** Lembur disetujui yang diteruskan ke keuangan untuk pusat biaya pada bulan tanggal mulai lembar biaya. */
    public function overtime(SimCostCenter $center, CarbonInterface $start): OvertimeCost
    {
        $total = $this->overtime->forwardedFor($center->id, $start);

        return new OvertimeCost($total['amount'], $total['hours'], $total['numbers'], $total['count']);
    }
}
