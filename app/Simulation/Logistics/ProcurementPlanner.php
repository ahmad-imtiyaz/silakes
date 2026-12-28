<?php

namespace App\Simulation\Logistics;

use App\Enums\StockLocationType;
use App\Enums\StockMovementType;
use App\Models\Simulation\SimDemandProposal;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrderLine;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimSupplier;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Perhitungan rencana kebutuhan U-05C (dokumen Bu Arum: "Gunakan saldo, konsumsi, dan usulan unit
 * untuk merencanakan kebutuhan"; keputusan 2 user 28 Des 2026):
 *
 *   perkiraan pemakaian = nilai terbesar antara konsumsi bulan lalu dan total usulan unit
 *   kebutuhan           = perkiraan pemakaian + stok minimum − saldo (bila negatif → 0)
 *
 * Saldo = stok layak di semua gudang dan unit (tanpa karantina dan bets kedaluwarsa), karena stok
 * itu tidak bisa dipakai. Konsumsi bulan lalu = pemakaian di semua unit pada bulan kalender
 * sebelum bulan saat rencana dihitung.
 */
class ProcurementPlanner
{
    /** Rumus kebutuhan. Contoh rancangan: konsumsi 25, usulan 30, minimum 20, saldo 25 → 25. */
    public static function need(int $stockOnHand, int $consumption, int $unitProposal, int $minStock): int
    {
        return max(0, max($consumption, $unitProposal) + $minStock - $stockOnHand);
    }

    /** Bulan pertama yang boleh direncanakan/diusulkan: bulan berjalan. */
    public static function firstPlannableMonth(): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfMonth();
    }

    /** Bulan konsumsi yang dipakai rumus: bulan kalender sebelum bulan saat dihitung. */
    public static function consumptionMonth(?CarbonInterface $at = null): CarbonImmutable
    {
        return CarbonImmutable::instance($at ?? now())->startOfMonth()->subMonth();
    }

    /** Stok layak barang di semua gudang dan unit. */
    public function stockOnHand(SimItem $item): int
    {
        return (int) SimStockBatch::query()
            ->where('sim_item_id', $item->id)
            ->where('quantity', '>', 0)
            ->whereIn('sim_stock_location_id', SimStockLocation::query()->where('type', '!=', StockLocationType::Quarantine->value)->select('id'))
            ->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>', now()->toDateString()))
            ->sum('quantity');
    }

    /** Pemakaian barang di semua unit selama satu bulan kalender. */
    public function consumption(SimItem $item, CarbonInterface $month): int
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();

        return (int) -SimStockMovement::query()
            ->where('sim_item_id', $item->id)
            ->where('type', StockMovementType::Usage->value)
            ->whereBetween('moved_at', [$start, $start->endOfMonth()])
            ->sum('quantity');
    }

    /** Total usulan unit untuk bulan yang direncanakan. */
    public function unitProposal(SimItem $item, CarbonInterface $period): int
    {
        return (int) SimDemandProposal::query()
            ->where('sim_item_id', $item->id)
            ->whereDate('period', CarbonImmutable::instance($period)->startOfMonth()->toDateString())
            ->sum('quantity');
    }

    /** Perkiraan harga: harga bets yang paling akhir masuk, lalu harga pesanan terakhir, lalu 0. */
    public function estimatedPrice(SimItem $item): float
    {
        $batchCost = SimStockBatch::query()->where('sim_item_id', $item->id)->orderByDesc('received_at')->orderByDesc('id')->value('unit_cost');

        if ($batchCost !== null) {
            return (float) $batchCost;
        }

        return (float) (SimPurchaseOrderLine::query()->where('sim_item_id', $item->id)->orderByDesc('id')->value('unit_price') ?? 0);
    }

    /**
     * Angka satu baris rencana untuk satu barang.
     *
     * @return array{stock_on_hand: int, consumption: int, unit_proposal: int, min_stock: int, calculated_quantity: int}
     */
    public function figures(SimItem $item, CarbonInterface $period, CarbonInterface $consumptionMonth): array
    {
        $stock = $this->stockOnHand($item);
        $consumption = $this->consumption($item, $consumptionMonth);
        $proposal = $this->unitProposal($item, $period);

        return [
            'stock_on_hand' => $stock,
            'consumption' => $consumption,
            'unit_proposal' => $proposal,
            'min_stock' => $item->min_stock,
            'calculated_quantity' => self::need($stock, $consumption, $proposal, $item->min_stock),
        ];
    }

    /**
     * Jumlah barang yang sudah dipesan dari rencana ini (semua pesanan yang merujuk rencana).
     *
     * @return array<int, int> id barang => jumlah dipesan
     */
    public function orderedQuantities(SimProcurementPlan $plan): array
    {
        return SimPurchaseOrderLine::query()
            ->whereHas('order', fn ($q) => $q->where('sim_procurement_plan_id', $plan->id))
            ->selectRaw('sim_item_id, sum(quantity) as total')
            ->groupBy('sim_item_id')
            ->pluck('total', 'sim_item_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * Usulan pesanan dari rencana yang disetujui: sisa yang belum dipesan, dikelompokkan per pemasok
     * utama dan gudang tujuan (satu pesanan = satu pemasok + satu gudang).
     *
     * @return list<array{supplier: ?SimSupplier, warehouse: SimStockLocation, lines: list<array{item: SimItem, quantity: int, unit_price: float}>}>
     */
    public function orderSuggestions(SimProcurementPlan $plan): array
    {
        $plan->loadMissing('lines.item.defaultSupplier', 'lines.item.warehouse');
        $ordered = $this->orderedQuantities($plan);
        $groups = [];

        foreach ($plan->lines as $line) {
            $remaining = $line->proposed_quantity - ($ordered[$line->sim_item_id] ?? 0);

            if ($remaining <= 0) {
                continue;
            }

            $item = $line->item;
            $key = ($item->default_supplier_id ?? 0).'-'.$item->warehouse_id;
            $groups[$key] ??= ['supplier' => $item->defaultSupplier, 'warehouse' => $item->warehouse, 'lines' => []];
            $groups[$key]['lines'][] = ['item' => $item, 'quantity' => $remaining, 'unit_price' => (float) $line->unit_price];
        }

        return array_values($groups);
    }
}
