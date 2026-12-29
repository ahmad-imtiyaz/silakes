<?php

namespace App\Simulation\Logistics;

use App\Enums\ProcurementPlanStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimProcurementPlanLine;
use App\Models\Simulation\SimPurchaseOrderLine;
use App\Models\Simulation\SimStockMovement;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Usulan pemesanan ulang U-05C (Tahap 3, rancangan 18, keputusan 1 user 29 Des 2026):
 *
 *   pemakaian rata-rata per hari = pemakaian di semua unit selama 30 hari terakhir ÷ 30
 *   titik pesan ulang (TPU)      = stok minimum + pemakaian rata-rata per hari × waktu tunggu pemasok, dibulatkan ke atas
 *   diusulkan bila               stok layak + dalam proses ≤ TPU
 *   jumlah usulan                = stok maksimum − (stok layak + dalam proses), minimal 0
 *
 * Dalam proses = sisa pesanan terbuka + jumlah rencana (bulanan atau pemesanan ulang) yang diajukan atau
 * disetujui tetapi belum dijadikan pesanan, supaya barang yang sama tidak dipesan dua kali.
 */
class ReorderPlanner
{
    public const USAGE_WINDOW_DAYS = 30;

    public function __construct(private ProcurementPlanner $planner) {}

    /** TPU dengan hitungan bilangan bulat: minimum + ⌈pemakaian 30 hari × waktu tunggu ÷ 30⌉. Contoh 40 + ⌈6 × 5 ÷ 30⌉ = 41. */
    public static function reorderPoint(int $minStock, int $usage, int $leadTimeDays): int
    {
        $window = self::USAGE_WINDOW_DAYS;

        return $minStock + intdiv($usage * $leadTimeDays + $window - 1, $window);
    }

    /** Jumlah usulan sampai stok maksimum. Contoh: maksimum 100, tersedia 21 → 79. */
    public static function suggestedQuantity(int $maxStock, int $available): int
    {
        return max(0, $maxStock - $available);
    }

    /** Pemakaian barang di semua unit selama 30 hari terakhir. */
    public function usage(SimItem $item, ?CarbonInterface $at = null): int
    {
        $end = CarbonImmutable::instance($at ?? now());

        return (int) -SimStockMovement::query()
            ->where('sim_item_id', $item->id)
            ->where('type', StockMovementType::Usage->value)
            ->whereBetween('moved_at', [$end->subDays(self::USAGE_WINDOW_DAYS), $end])
            ->sum('quantity');
    }

    /**
     * Barang yang sudah dalam proses pengadaan: sisa pesanan terbuka + sisa rencana diajukan/disetujui.
     * Rencana yang sedang disusun ($except) tidak ikut dihitung.
     */
    public function inProcess(SimItem $item, ?SimProcurementPlan $except = null): int
    {
        $openOrders = (int) SimPurchaseOrderLine::query()
            ->where('sim_item_id', $item->id)
            ->whereHas('order', fn ($q) => $q->operational()->whereIn('status', [PurchaseOrderStatus::Ordered->value, PurchaseOrderStatus::Partial->value]))
            ->selectRaw('coalesce(sum(quantity - received_quantity), 0) as remaining')
            ->value('remaining');

        $planLines = SimProcurementPlanLine::query()
            ->where('sim_item_id', $item->id)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', [ProcurementPlanStatus::Submitted->value, ProcurementPlanStatus::Approved->value])
                ->when($except, fn ($q) => $q->whereKeyNot($except->id)))
            ->get(['sim_procurement_plan_id', 'proposed_quantity']);

        $planned = 0;
        foreach ($planLines as $line) {
            $ordered = (int) SimPurchaseOrderLine::query()
                ->where('sim_item_id', $item->id)
                ->whereHas('order', fn ($q) => $q->where('sim_procurement_plan_id', $line->sim_procurement_plan_id))
                ->sum('quantity');
            $planned += max(0, $line->proposed_quantity - $ordered);
        }

        return max(0, $openOrders) + $planned;
    }

    /**
     * Rincian rumus satu barang. Null bila barang tidak bisa dihitung (stok maksimum belum diisi).
     */
    public function figures(SimItem $item, ?SimProcurementPlan $except = null, ?CarbonInterface $at = null): ?ReorderFigures
    {
        if ($item->max_stock === null) {
            return null;
        }

        $item->loadMissing('defaultSupplier');
        $stock = $this->planner->stockOnHand($item);
        $inProcess = $this->inProcess($item, $except);
        $usage = $this->usage($item, $at);
        $leadTime = (int) ($item->defaultSupplier->lead_time_days ?? 0);
        $point = self::reorderPoint($item->min_stock, $usage, $leadTime);

        return new ReorderFigures(
            item: $item,
            stockOnHand: $stock,
            inProcess: $inProcess,
            usage: $usage,
            leadTimeDays: $leadTime,
            minStock: $item->min_stock,
            maxStock: $item->max_stock,
            reorderPoint: $point,
            reached: $stock + $inProcess <= $point,
            suggestedQuantity: self::suggestedQuantity($item->max_stock, $stock + $inProcess),
        );
    }

    /**
     * Semua barang aktif dengan rinciannya, urut kode. Barang tanpa stok maksimum tetap ada (rincian null).
     *
     * @return Collection<int, array{item: SimItem, figures: ?ReorderFigures}>
     */
    public function rows(?SimProcurementPlan $except = null): Collection
    {
        return SimItem::query()->with('defaultSupplier', 'warehouse')
            ->stockable()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->map(fn (SimItem $item) => ['item' => $item, 'figures' => $this->figures($item, $except)]);
    }

    /**
     * Barang yang mencapai titik pesan ulang dengan jumlah usulan > 0.
     *
     * @return Collection<int, ReorderFigures>
     */
    public function candidates(?SimProcurementPlan $except = null): Collection
    {
        return $this->rows($except)
            ->map(fn (array $row) => $row['figures'])
            ->filter(fn (?ReorderFigures $figures) => $figures !== null && $figures->reached && $figures->suggestedQuantity > 0)
            ->values();
    }
}
