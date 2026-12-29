<?php

namespace App\Simulation\Logistics;

use App\Enums\StockTransferStatus;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockTransfer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Isi halaman Stok U-05C (dokumen Bu Arum: "Tampilkan saldo per lokasi dan bets", keluaran
 * "Kartu stok dan peringatan"). Dihitung langsung dari saldo bets, tanpa tabel rekap.
 *
 * Stok minimum dibandingkan dengan saldo di gudang barang itu.
 */
final class StockOverview
{
    public const NEAR_EXPIRY_DAYS = 90;

    /** Chip peringatan: kunci => label & warna. */
    public const WARNINGS = [
        'empty' => ['label' => 'Kosong', 'tone' => 'danger'],
        'below_min' => ['label' => 'Di bawah minimum', 'tone' => 'warning'],
        'near_expiry' => ['label' => 'Kedaluwarsa ≤ 90 hari', 'tone' => 'warning'],
        'expired' => ['label' => 'Ada bets kedaluwarsa', 'tone' => 'danger'],
        'held' => ['label' => 'Tertahan', 'tone' => 'gray'],
    ];

    /**
     * Semua baris: setiap barang di gudangnya (walau kosong) dan di setiap lokasi lain yang pernah menyimpannya.
     *
     * @return Collection<int, StockRow>
     */
    public static function rows(): Collection
    {
        $items = SimItem::query()->with(['warehouse', 'defaultSupplier'])->stockable()->orderBy('code')->get();

        $locations = SimStockLocation::query()->orderBy('id')->get()->keyBy('id');
        $batches = SimStockBatch::query()
            ->whereIn('sim_item_id', $items->modelKeys())
            ->orderByRaw('case when expires_on is null then 1 else 0 end')
            ->orderBy('expires_on')
            ->orderBy('received_at')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (SimStockBatch $batch) => $batch->sim_item_id.'|'.$batch->sim_stock_location_id);

        $rows = collect();

        foreach ($items as $item) {
            $locationIds = collect([$item->warehouse_id]);

            foreach ($locations as $location) {
                if ($batches->has($item->id.'|'.$location->id)) {
                    $locationIds->push($location->id);
                }
            }

            foreach ($locationIds->unique()->sort()->values() as $locationId) {
                $location = $locations->get($locationId);

                if ($location !== null) {
                    $rows->push(self::row($item, $location, $batches->get($item->id.'|'.$location->id, new EloquentCollection)));
                }
            }
        }

        return $rows;
    }

    /**
     * Saring baris halaman Stok.
     *
     * @param  Collection<int, StockRow>  $rows
     * @param  array{location?: string, category?: string, search?: string, warning?: string}  $filters
     * @return Collection<int, StockRow>
     */
    public static function filter(Collection $rows, array $filters): Collection
    {
        $search = mb_strtolower(trim($filters['search'] ?? ''));

        return $rows->filter(fn (StockRow $row) => (($filters['location'] ?? '') === '' || $row->location->code === $filters['location'])
            && (($filters['category'] ?? '') === '' || $row->item->category->value === $filters['category'])
            && (($filters['warning'] ?? '') === '' || $row->has($filters['warning']))
            && ($search === '' || str_contains(mb_strtolower($row->item->code.' '.$row->item->name), $search)))
            ->values();
    }

    /**
     * @param  EloquentCollection<int, SimStockBatch>  $batches
     */
    public static function row(SimItem $item, SimStockLocation $location, EloquentCollection $batches): StockRow
    {
        $withStock = $batches->filter(fn (SimStockBatch $batch) => $batch->quantity > 0)->values();
        $balance = (int) $withStock->sum('quantity');
        $usable = $location->isQuarantine() ? collect() : $withStock->reject(fn (SimStockBatch $batch) => $batch->isExpired());
        $warnings = [];

        if ($location->isQuarantine()) {
            if ($balance > 0) {
                $warnings[] = 'held';
            }
        } else {
            if ($balance === 0) {
                $warnings[] = 'empty';
            } elseif ($location->id === $item->warehouse_id && $balance < $item->min_stock) {
                $warnings[] = 'below_min';
            }

            if ($usable->contains(fn (SimStockBatch $batch) => ($batch->daysToExpiry() ?? PHP_INT_MAX) <= self::NEAR_EXPIRY_DAYS)) {
                $warnings[] = 'near_expiry';
            }

            if ($withStock->contains(fn (SimStockBatch $batch) => $batch->isExpired())) {
                $warnings[] = 'expired';
            }
        }

        return new StockRow(
            item: $item,
            location: $location,
            balance: $balance,
            available: (int) $usable->sum('quantity'),
            value: round((float) $withStock->sum(fn (SimStockBatch $batch) => $batch->quantity * (float) $batch->unit_cost), 2),
            batches: $withStock,
            nearestExpiry: $usable->first()?->expires_on,
            warnings: $warnings,
        );
    }

    /**
     * Jumlah baris per peringatan + kiriman dalam perjalanan (untuk kartu ringkasan).
     *
     * @param  Collection<int, StockRow>  $rows
     * @return array<string, int>
     */
    public static function counts(Collection $rows): array
    {
        $counts = [];

        foreach (array_keys(self::WARNINGS) as $key) {
            $counts[$key] = $rows->filter(fn (StockRow $row) => $row->has($key))->count();
        }

        $counts['in_transit'] = SimStockTransfer::query()->where('status', StockTransferStatus::InTransit->value)->count();

        return $counts;
    }

    /**
     * Kiriman yang sudah keluar dari gudang tetapi belum diterima unit.
     *
     * @return EloquentCollection<int, SimStockTransfer>
     */
    public static function inTransit(): EloquentCollection
    {
        return SimStockTransfer::query()
            ->with(['source', 'destination', 'lines.item'])
            ->where('status', StockTransferStatus::InTransit->value)
            ->orderBy('shipped_at')
            ->get();
    }
}
