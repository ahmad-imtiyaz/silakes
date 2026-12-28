<?php

namespace App\Simulation\Logistics;

use App\Enums\StockHoldStatus;
use App\Enums\StockLocationType;
use App\Enums\StockMovementType;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Laporan persediaan bulanan dan angka dasbor U-05C (dokumen Bu Arum: "Sajikan barang masuk dan
 * keluar, saldo per gudang, stok minimum atau kosong, kedaluwarsa, dan distribusi per unit";
 * keluaran "Laporan persediaan bulanan"). Semua dihitung dari kartu stok, tanpa tabel rekap:
 *
 *   saldo awal + masuk − keluar = saldo akhir   (per barang per lokasi)
 *
 * Nilai rupiah = jumlah × harga satuan yang tersimpan di setiap baris kartu stok.
 */
class InventoryReport
{
    /** Jenis baris kartu stok yang dihitung sebagai "masuk" dan "keluar" di ringkasan dasbor. */
    public const IN_TYPES = [StockMovementType::Receipt, StockMovementType::TransferIn, StockMovementType::HoldIn];

    public const OUT_TYPES = [StockMovementType::TransferOut, StockMovementType::Usage, StockMovementType::HoldOut, StockMovementType::Return, StockMovementType::Disposal];

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function bounds(CarbonInterface $month): array
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();

        return [$start, $start->endOfMonth()];
    }

    /**
     * Laporan persediaan bulanan: satu baris per barang per lokasi yang punya riwayat sampai akhir bulan.
     *
     * @param  list<int>|null  $locationIds  null = semua gudang
     * @return list<array{item: SimItem, location: SimStockLocation, opening: int, in: int, out: int, closing: int, opening_value: float, in_value: float, out_value: float, closing_value: float}>
     */
    public function monthly(CarbonInterface $month, ?array $locationIds = null): array
    {
        [$start, $end] = self::bounds($month);
        $locationIds ??= SimStockLocation::query()->where('type', StockLocationType::Warehouse->value)->orderBy('id')->pluck('id')->all();

        $aggregates = SimStockMovement::query()
            ->whereIn('sim_stock_location_id', $locationIds)
            ->where('moved_at', '<=', $end)
            ->selectRaw('sim_item_id, sim_stock_location_id')
            ->selectRaw('sum(case when moved_at < ? then quantity else 0 end) as opening', [$start])
            ->selectRaw('sum(case when moved_at >= ? and quantity > 0 then quantity else 0 end) as qty_in', [$start])
            ->selectRaw('sum(case when moved_at >= ? and quantity < 0 then -quantity else 0 end) as qty_out', [$start])
            ->selectRaw('sum(case when moved_at < ? then quantity * unit_cost else 0 end) as opening_value', [$start])
            ->selectRaw('sum(case when moved_at >= ? and quantity > 0 then quantity * unit_cost else 0 end) as in_value', [$start])
            ->selectRaw('sum(case when moved_at >= ? and quantity < 0 then -quantity * unit_cost else 0 end) as out_value', [$start])
            ->groupBy('sim_item_id', 'sim_stock_location_id')
            ->get();

        $items = SimItem::withTrashed()->whereKey($aggregates->pluck('sim_item_id')->unique()->all())->get()->keyBy('id');
        $locations = SimStockLocation::query()->whereKey($locationIds)->get()->keyBy('id');
        $order = array_flip($locationIds);
        $rows = [];

        foreach ($aggregates as $row) {
            $item = $items->get((int) $row->getAttribute('sim_item_id'));
            $location = $locations->get((int) $row->getAttribute('sim_stock_location_id'));

            if ($item === null || $location === null) {
                continue;
            }

            $opening = (int) $row->getAttribute('opening');
            $in = (int) $row->getAttribute('qty_in');
            $out = (int) $row->getAttribute('qty_out');
            $openingValue = round((float) $row->getAttribute('opening_value'), 2);
            $inValue = round((float) $row->getAttribute('in_value'), 2);
            $outValue = round((float) $row->getAttribute('out_value'), 2);

            $rows[] = [
                'item' => $item,
                'location' => $location,
                'opening' => $opening,
                'in' => $in,
                'out' => $out,
                'closing' => $opening + $in - $out,
                'opening_value' => $openingValue,
                'in_value' => $inValue,
                'out_value' => $outValue,
                'closing_value' => round($openingValue + $inValue - $outValue, 2),
            ];
        }

        usort($rows, fn (array $a, array $b) => [$order[$a['location']->id] ?? 0, $a['item']->code] <=> [$order[$b['location']->id] ?? 0, $b['item']->code]);

        return $rows;
    }

    /**
     * Ringkasan masuk dan keluar per jenis selama sebulan (semua lokasi).
     *
     * @return array<string, array{quantity: int, value: float}> nilai StockMovementType => jumlah & nilai (selalu positif)
     */
    public function flowsByType(CarbonInterface $month): array
    {
        [$start, $end] = self::bounds($month);

        $rows = SimStockMovement::query()
            ->whereBetween('moved_at', [$start, $end])
            ->selectRaw('type, sum(quantity) as qty, sum(quantity * unit_cost) as value')
            ->groupBy('type')
            ->get()
            ->keyBy(fn (SimStockMovement $m): string => (string) $m->getRawOriginal('type'));

        $flows = [];

        foreach (StockMovementType::cases() as $type) {
            $row = $rows->get($type->value);
            $flows[$type->value] = [
                'quantity' => abs((int) ($row?->getAttribute('qty') ?? 0)),
                'value' => round(abs((float) ($row?->getAttribute('value') ?? 0)), 2),
            ];
        }

        return $flows;
    }

    /**
     * Distribusi per unit pemakai selama sebulan: barang yang diterima unit dari gudang dan yang dipakai.
     *
     * @return list<array{location: SimStockLocation, received: int, received_value: float, used: int, used_value: float}>
     */
    public function distributionByUnit(CarbonInterface $month): array
    {
        [$start, $end] = self::bounds($month);
        $units = SimStockLocation::query()->where('type', StockLocationType::Unit->value)->orderBy('id')->get();

        $rows = SimStockMovement::query()
            ->whereBetween('moved_at', [$start, $end])
            ->whereIn('sim_stock_location_id', $units->pluck('id'))
            ->whereIn('type', [StockMovementType::TransferIn->value, StockMovementType::Usage->value])
            ->selectRaw('sim_stock_location_id, type, sum(quantity) as qty, sum(quantity * unit_cost) as value')
            ->groupBy('sim_stock_location_id', 'type')
            ->get();

        return array_values($units->map(function (SimStockLocation $unit) use ($rows): array {
            $pick = fn (StockMovementType $type) => $rows->first(fn (SimStockMovement $m) => (int) $m->getAttribute('sim_stock_location_id') === $unit->id && $m->getRawOriginal('type') === $type->value);
            $received = $pick(StockMovementType::TransferIn);
            $used = $pick(StockMovementType::Usage);

            return [
                'location' => $unit,
                'received' => abs((int) ($received?->getAttribute('qty') ?? 0)),
                'received_value' => round(abs((float) ($received?->getAttribute('value') ?? 0)), 2),
                'used' => abs((int) ($used?->getAttribute('qty') ?? 0)),
                'used_value' => round(abs((float) ($used?->getAttribute('value') ?? 0)), 2),
            ];
        })->all());
    }

    /**
     * Saldo dan nilai per gudang (dan karantina) pada akhir bulan.
     *
     * @return list<array{location: SimStockLocation, quantity: int, value: float}>
     */
    public function balancesAt(CarbonInterface $month): array
    {
        [, $end] = self::bounds($month);
        /** @var Collection<int, SimStockLocation> $locations */
        $locations = SimStockLocation::query()->whereIn('type', [StockLocationType::Warehouse->value, StockLocationType::Quarantine->value])->orderBy('id')->get();

        $sums = SimStockMovement::query()
            ->whereIn('sim_stock_location_id', $locations->pluck('id'))
            ->where('moved_at', '<=', $end)
            ->selectRaw('sim_stock_location_id, sum(quantity) as qty, sum(quantity * unit_cost) as value')
            ->groupBy('sim_stock_location_id')
            ->get()
            ->keyBy(fn (SimStockMovement $m) => (int) $m->getAttribute('sim_stock_location_id'));

        return array_values($locations->map(fn (SimStockLocation $location) => [
            'location' => $location,
            'quantity' => (int) ($sums->get($location->id)?->getAttribute('qty') ?? 0),
            'value' => round((float) ($sums->get($location->id)?->getAttribute('value') ?? 0), 2),
        ])->all());
    }

    /**
     * Angka dasbor persediaan satu bulan. Peringatan stok (minimum, kosong, kedaluwarsa) memakai
     * keadaan saat ini, seperti halaman Stok.
     *
     * @return array{month: CarbonImmutable, received: array{quantity: int, value: float}, issued: array{quantity: int, value: float}, flows: array<string, array{quantity: int, value: float}>, balances: list<array{location: SimStockLocation, quantity: int, value: float}>, distribution: list<array{location: SimStockLocation, received: int, received_value: float, used: int, used_value: float}>, warnings: array<string, int>, held: int}
     */
    public function dashboard(CarbonInterface $month): array
    {
        $flows = $this->flowsByType($month);
        $sum = fn (array $types, string $key) => array_sum(array_map(fn (StockMovementType $type) => $flows[$type->value][$key], $types));

        return [
            'month' => CarbonImmutable::instance($month)->startOfMonth(),
            'received' => [
                'quantity' => $flows[StockMovementType::Receipt->value]['quantity'],
                'value' => $flows[StockMovementType::Receipt->value]['value'],
            ],
            'issued' => [
                'quantity' => (int) $sum([StockMovementType::Usage, StockMovementType::Return, StockMovementType::Disposal], 'quantity'),
                'value' => round((float) $sum([StockMovementType::Usage, StockMovementType::Return, StockMovementType::Disposal], 'value'), 2),
            ],
            'flows' => $flows,
            'balances' => $this->balancesAt($month),
            'distribution' => $this->distributionByUnit($month),
            'warnings' => StockOverview::counts(StockOverview::rows()),
            'held' => SimStockHold::query()->whereIn('status', [StockHoldStatus::Held->value, StockHoldStatus::DisposalRequested->value])->count(),
        ];
    }
}
