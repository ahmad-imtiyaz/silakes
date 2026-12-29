<?php

namespace App\Simulation\Logistics;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Enums\TemperatureSource;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockTransfer;
use App\Models\Simulation\SimStockUsage;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use LogicException;

/**
 * Menyalin data logistik U-05C dari paket data ke workspace (dipanggil SimWorkspaceSeeder).
 *
 * Saldo bets di paket adalah saldo SAAT INI. Saldo awal tiap bets dihitung mundur dari riwayat
 * (saldo awal = saldo kini − masuk + keluar), ditulis ke kartu stok pada tanggal masuk bets, lalu
 * riwayat diputar ulang secara berurutan. Di akhir, saldo bets dicocokkan dengan paket.
 */
class LogisticsDataCopier
{
    private StockLedger $ledger;

    public function __construct(
        private SimNumberGenerator $numbers,
        StockLedger $ledger,
        private TemperatureSensor $sensor,
        private ExcursionDetector $detector,
    ) {
        $this->ledger = $ledger->forDataset();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units  kode unit layanan => id
     */
    public function copy(SimWorkspace $workspace, array $payload, ?int $facilityId, array $units): void
    {
        $suppliers = [];
        foreach ($this->rows($payload, 'suppliers') as $row) {
            $suppliers[$row['code']] = SimSupplier::query()->create(Arr::only($row, ['code', 'name', 'contact', 'address', 'lead_time_days']))->id;
        }

        /** @var array<string, SimStockLocation> $locations */
        $locations = [];
        foreach ($this->rows($payload, 'stock_locations') as $row) {
            $locations[$row['code']] = SimStockLocation::query()->create([
                ...Arr::only($row, ['code', 'name', 'type', 'category']),
                'sim_facility_id' => $facilityId,
                'sim_service_unit_id' => isset($row['unit']) ? ($units[$row['unit']] ?? null) : null,
            ]);
        }

        if ($locations === []) {
            return; // paket tanpa data logistik
        }

        /** @var array<string, SimItem> $items */
        $items = [];
        $prices = [];
        foreach ($this->rows($payload, 'items') as $row) {
            $items[$row['code']] = SimItem::query()->create([
                ...Arr::only($row, ['code', 'name', 'category', 'base_unit', 'package_unit', 'has_expiry', 'rack', 'min_stock', 'max_stock',
                    'storage_condition', 'stability_note', 'is_asset', 'asset_group', 'useful_life_months', 'residual_value']),
                'package_size' => $row['package_size'] ?? 1,
                'default_supplier_id' => isset($row['supplier']) ? $suppliers[$row['supplier']] : null,
                'warehouse_id' => $locations[$row['warehouse']]->id,
            ]);
            $prices[$row['code']] = (float) ($row['price'] ?? 0);
        }

        $today = CarbonImmutable::now();
        $identities = $this->batchIdentities($this->rows($payload, 'stock_batches'), $prices, $today);
        $history = $this->rows($payload, 'stock_history');
        usort($history, fn (array $a, array $b) => $b['days_ago'] <=> $a['days_ago']);

        $this->writeOpenings($this->rows($payload, 'stock_batches'), $history, $identities, $items, $locations);
        $this->replayHistory($workspace, $history, $items, $locations, $facilityId, $today);
        $this->assertBalances($this->rows($payload, 'stock_batches'), $items, $locations);

        $this->writeOrderHistory($this->rows($payload, 'purchase_order_history'), $suppliers, $items, $locations, $prices, $identities, $facilityId, $today);

        $leadTimes = SimSupplier::query()->pluck('lead_time_days', 'id');

        foreach ($this->rows($payload, 'purchase_orders') as $row) {
            $orderedAt = $today->subDays((int) $row['days_ago'])->setTime(10, 0);
            $order = SimPurchaseOrder::query()->create([
                'sim_facility_id' => $facilityId,
                'po_number' => $this->numbers->logisticsNumber($workspace, 'PO'),
                'sim_supplier_id' => $suppliers[$row['supplier']],
                'sim_stock_location_id' => $locations[$row['location']]->id,
                'status' => PurchaseOrderStatus::Ordered,
                'ordered_at' => $orderedAt,
                'expected_at' => $orderedAt->addDays((int) ($leadTimes[$suppliers[$row['supplier']]] ?? 0))->toDateString(),
                'notes' => $row['notes'] ?? null,
            ]);

            foreach ($row['lines'] as $line) {
                $order->lines()->create([
                    'sim_item_id' => $items[$line['item']]->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'] ?? $prices[$line['item']],
                ]);
            }
        }

        $assets = $this->writeAssets($workspace, $this->rows($payload, 'assets'), $items, $locations, $facilityId, $today);
        $this->writeTemperaturePoints($workspace, $payload, $assets, $locations, $facilityId, $today);
    }

    /**
     * Aset awal paket (Tahap 3): nomor AST- urut ruang, tanggal perolehan = tanggal 10 pada bulan
     * `acquired_months_ago` bulan sebelum bulan berjalan. Lokasi unit → dipakai, lokasi gudang → dipakai juga
     * (aset kerja gudang itu sendiri, mis. meja kerja).
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, SimItem>  $items
     * @param  array<string, SimStockLocation>  $locations
     * @return array<string, SimAsset> kunci aset di paket => aset
     */
    private function writeAssets(SimWorkspace $workspace, array $rows, array $items, array $locations, ?int $facilityId, CarbonImmutable $today): array
    {
        $assets = [];

        foreach ($rows as $row) {
            $assets[(string) $row['key']] = SimAsset::query()->create([
                'sim_facility_id' => $facilityId,
                'asset_number' => $this->numbers->logisticsNumber($workspace, 'AST'),
                'sim_item_id' => isset($row['item']) ? $items[$row['item']]->id : null,
                'name' => $row['name'],
                'asset_group' => $row['group'],
                'serial_number' => $row['serial'] ?? null,
                'sim_stock_location_id' => $locations[$row['location']]->id,
                'acquired_on' => $today->startOfMonth()->subMonthsNoOverflow((int) $row['acquired_months_ago'])->addDays(9)->toDateString(),
                'acquisition_cost' => $row['cost'],
                'useful_life_months' => $row['life'],
                'residual_value' => $row['residual'] ?? 0,
                'condition' => $row['condition'] ?? AssetCondition::Good->value,
                'status' => $row['status'] ?? AssetStatus::InUse->value,
                'notes' => $row['notes'] ?? null,
            ]);
        }

        return $assets;
    }

    /**
     * Titik pantau suhu + riwayat bacaan sensor tiruan (Tahap 3). Kejadian paket diubah ke waktu mutlak dan
     * disimpan di titik, sehingga **Ambil data sensor** saat praktik memberi angka yang sama. Penyimpangan
     * riwayat langsung dicari (PSU-0001 berstatus terbuka).
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, SimAsset>  $assets
     * @param  array<string, SimStockLocation>  $locations
     */
    private function writeTemperaturePoints(SimWorkspace $workspace, array $payload, array $assets, array $locations, ?int $facilityId, CarbonImmutable $today): void
    {
        $days = (int) ($payload['temperature_history_days'] ?? 7);

        foreach ($this->rows($payload, 'temperature_points') as $row) {
            $events = [];
            foreach ((array) ($row['events'] ?? []) as $event) {
                [$hour, $minute] = array_map(intval(...), explode(':', (string) $event['from']));
                $events[] = [
                    'from' => $today->subDays((int) $event['nights_ago'])->setTime($hour, $minute)->format('Y-m-d H:i:s'),
                    'values' => array_values((array) $event['values']),
                ];
            }

            $point = SimTemperaturePoint::query()->create([
                'sim_facility_id' => $facilityId,
                'code' => $row['code'],
                'name' => $row['name'],
                'sim_stock_location_id' => $locations[$row['location']]->id,
                'sim_asset_id' => isset($row['asset']) ? $assets[$row['asset']]->id : null,
                'device_code' => $row['device'] ?? null,
                'storage_condition' => $row['storage'],
                'min_temp' => $row['min'],
                'max_temp' => $row['max'],
                'interval_minutes' => $row['interval'] ?? 30,
                'sensor_events' => $events === [] ? null : $events,
            ]);

            $rows = [];
            foreach ($this->sensor->readings($point, $today->subDays($days), $today) as $reading) {
                $rows[] = [
                    'sim_workspace_id' => $workspace->id,
                    'sim_temperature_point_id' => $point->id,
                    'read_at' => $reading['read_at']->format('Y-m-d H:i:s'),
                    'temperature' => $reading['temperature'],
                    'source' => TemperatureSource::Sensor->value,
                    'created_at' => $today,
                    'updated_at' => $today,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                SimTemperatureReading::query()->insert($chunk);
            }

            $this->detector->detect($workspace, $point);
        }
    }

    /**
     * Dokumen riwayat pesanan & penerimaan sebelum saldo awal (PO-H…, PNR-H…; Tahap 3). Nomor ditulis apa adanya
     * (tidak memakai penomoran ruang), tanpa baris kartu stok, dan ditandai `is_history`.
     *
     * @param  list<array<string, mixed>>  $orders
     * @param  array<string, int>  $suppliers
     * @param  array<string, SimItem>  $items
     * @param  array<string, SimStockLocation>  $locations
     * @param  array<string, float>  $prices
     * @param  array<string, BatchData>  $identities
     */
    private function writeOrderHistory(array $orders, array $suppliers, array $items, array $locations, array $prices, array $identities, ?int $facilityId, CarbonImmutable $today): void
    {
        foreach ($orders as $row) {
            $accepted = [];
            $lastReceipt = null; // hari lalu penerimaan terakhir (angka terkecil)
            foreach ($row['receipts'] as $receipt) {
                $lastReceipt = min($lastReceipt ?? PHP_INT_MAX, (int) $receipt['days_ago']);
                foreach ($receipt['lines'] as $line) {
                    $accepted[$line['item']] = ($accepted[$line['item']] ?? 0) + (int) $line['accepted'];
                }
            }

            $closed = isset($row['close_reason']);
            $order = SimPurchaseOrder::query()->create([
                'sim_facility_id' => $facilityId,
                'po_number' => $row['number'],
                'sim_supplier_id' => $suppliers[$row['supplier']],
                'sim_stock_location_id' => $locations[$row['location']]->id,
                'status' => $closed ? PurchaseOrderStatus::Closed : PurchaseOrderStatus::Completed,
                'is_history' => true,
                'ordered_at' => $today->subDays((int) $row['ordered_days_ago'])->setTime(10, 0),
                'expected_at' => $today->subDays((int) $row['expected_days_ago'])->toDateString(),
                'closed_at' => $closed && $lastReceipt !== null ? $today->subDays($lastReceipt)->setTime(15, 0) : null,
                'close_reason' => $row['close_reason'] ?? null,
                'notes' => $row['notes'] ?? 'Dokumen riwayat sebelum saldo awal (paket data)',
            ]);

            $orderLines = [];
            foreach ($row['lines'] as $line) {
                $orderLines[$line['item']] = $order->lines()->create([
                    'sim_item_id' => $items[$line['item']]->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'] ?? $prices[$line['item']],
                    'received_quantity' => $accepted[$line['item']] ?? 0,
                ]);
            }

            foreach ($row['receipts'] as $receipt) {
                $goodsReceipt = SimGoodsReceipt::query()->create([
                    'sim_facility_id' => $facilityId,
                    'receipt_number' => $receipt['number'],
                    'sim_purchase_order_id' => $order->id,
                    'sim_stock_location_id' => $order->sim_stock_location_id,
                    'delivery_note' => $receipt['delivery_note'] ?? null,
                    'received_at' => $today->subDays((int) $receipt['days_ago'])->setTime(10, 0),
                    'notes' => 'Riwayat paket data',
                ]);

                foreach ($receipt['lines'] as $line) {
                    $orderLine = $orderLines[$line['item']];
                    $identity = $identities[$line['item'].'|'.($line['batch'] ?? '')] ?? null;
                    $goodsReceipt->lines()->create([
                        'sim_purchase_order_line_id' => $orderLine->id,
                        'sim_item_id' => $orderLine->sim_item_id,
                        'delivered_quantity' => $line['delivered'],
                        'accepted_quantity' => $line['accepted'],
                        'rejected_quantity' => (int) $line['delivered'] - (int) $line['accepted'],
                        'condition_note' => $line['condition_note'] ?? null,
                        'batch_number' => $line['batch'] ?? null,
                        'expires_on' => $identity?->expiresOn?->toDateString(),
                        'unit_cost' => $orderLine->unit_price,
                    ]);
                }
            }
        }
    }

    /**
     * Kedaluwarsa, harga, dan tanggal masuk per (barang, nomor bets), dari baris pertama yang menyebutnya.
     *
     * @param  list<array<string, mixed>>  $batches
     * @param  array<string, float>  $prices
     * @return array<string, BatchData>
     */
    private function batchIdentities(array $batches, array $prices, CarbonImmutable $today): array
    {
        $identities = [];

        foreach ($batches as $row) {
            $key = $row['item'].'|'.$row['batch'];

            if (isset($identities[$key]) || ! isset($row['received_days_ago'])) {
                continue;
            }

            $identities[$key] = new BatchData(
                $row['batch'],
                isset($row['expires_in_days']) ? $today->addDays((int) $row['expires_in_days'])->startOfDay() : null,
                (float) ($row['unit_cost'] ?? $prices[$row['item']]),
                $today->subDays((int) $row['received_days_ago'])->setTime(9, 0),
            );
        }

        return $identities;
    }

    /**
     * @param  list<array<string, mixed>>  $batches
     * @param  list<array<string, mixed>>  $history
     * @param  array<string, BatchData>  $identities
     * @param  array<string, SimItem>  $items
     * @param  array<string, SimStockLocation>  $locations
     */
    private function writeOpenings(array $batches, array $history, array $identities, array $items, array $locations): void
    {
        $net = []; // perubahan bersih riwayat per "barang|lokasi|bets"
        foreach ($history as $event) {
            if ($event['type'] === 'transfer') {
                foreach ($event['lines'] as $line) {
                    $net[$line['item'].'|'.$event['from'].'|'.$line['batch']] = ($net[$line['item'].'|'.$event['from'].'|'.$line['batch']] ?? 0) - $line['quantity'];
                    $net[$line['item'].'|'.$event['to'].'|'.$line['batch']] = ($net[$line['item'].'|'.$event['to'].'|'.$line['batch']] ?? 0) + $line['quantity'];
                }
            } else {
                $key = $event['item'].'|'.$event['location'].'|'.$event['batch'];
                $net[$key] = ($net[$key] ?? 0) - $event['quantity'];
            }
        }

        $openings = [];
        foreach ($batches as $row) {
            $identity = $identities[$row['item'].'|'.$row['batch']] ?? throw new LogicException("Bets {$row['batch']} ({$row['item']}) di paket tidak punya tanggal masuk.");
            $opening = (int) $row['quantity'] - ($net[$row['item'].'|'.$row['location'].'|'.$row['batch']] ?? 0);

            if ($opening < 0) {
                throw new LogicException("Paket data tidak konsisten: saldo awal bets {$row['batch']} ({$row['item']}) di {$row['location']} menjadi {$opening}.");
            }

            if ($opening > 0) {
                $openings[] = ['row' => $row, 'identity' => $identity, 'quantity' => $opening];
            }
        }

        // Ditulis urut tanggal masuk supaya saldo setelah tiap baris kartu stok berurutan benar.
        usort($openings, fn (array $a, array $b) => $a['identity']->receivedAt <=> $b['identity']->receivedAt);

        foreach ($openings as $opening) {
            $this->ledger->stockIn(
                $items[$opening['row']['item']],
                $locations[$opening['row']['location']],
                $opening['identity'],
                $opening['quantity'],
                StockMovementType::Opening,
                note: 'Saldo awal paket data',
                at: $opening['identity']->receivedAt,
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $history  sudah urut dari yang paling lama
     * @param  array<string, SimItem>  $items
     * @param  array<string, SimStockLocation>  $locations
     */
    private function replayHistory(SimWorkspace $workspace, array $history, array $items, array $locations, ?int $facilityId, CarbonImmutable $today): void
    {
        foreach ($history as $event) {
            $at = $today->subDays((int) $event['days_ago'])->setTime(9, 30);

            if ($event['type'] === 'transfer') {
                $source = $locations[$event['from']];
                $destination = $locations[$event['to']];
                $transfer = SimStockTransfer::query()->create([
                    'sim_facility_id' => $facilityId,
                    'transfer_number' => $this->numbers->logisticsNumber($workspace, 'PMT'),
                    'source_location_id' => $source->id,
                    'destination_location_id' => $destination->id,
                    'status' => StockTransferStatus::Received,
                    'requested_at' => $at->subHours(2),
                    'decided_at' => $at->subHour(),
                    'shipped_at' => $at,
                    'received_at' => $at->addHour(),
                    'notes' => 'Riwayat paket data',
                ]);
                $reference = new StockReference(SimStockTransfer::REFERENCE, $transfer->id, $transfer->transfer_number);

                foreach ($event['lines'] as $line) {
                    $item = $items[$line['item']];
                    $transfer->lines()->create([
                        'sim_item_id' => $item->id,
                        'requested_quantity' => $line['quantity'],
                        'approved_quantity' => $line['quantity'],
                        'shipped_quantity' => $line['quantity'],
                    ]);

                    $batch = $this->batch($item, $source, $line['batch']);
                    $this->ledger->stockOut($batch, $line['quantity'], StockMovementType::TransferOut, $reference, "Ke {$destination->name}", $at);
                    $this->ledger->stockIn($item, $destination, BatchData::fromBatch($batch), $line['quantity'], StockMovementType::TransferIn, $reference, "Dari {$source->name}", $at->addHour());
                }

                continue;
            }

            $item = $items[$event['item']];
            $location = $locations[$event['location']];
            $usage = SimStockUsage::query()->create([
                'sim_facility_id' => $facilityId,
                'usage_number' => $this->numbers->logisticsNumber($workspace, 'PKI'),
                'sim_stock_location_id' => $location->id,
                'sim_item_id' => $item->id,
                'quantity' => $event['quantity'],
                'purpose' => $event['purpose'] ?? null,
                'used_at' => $at,
            ]);

            $this->ledger->stockOut(
                $this->batch($item, $location, $event['batch']),
                $event['quantity'],
                StockMovementType::Usage,
                new StockReference(SimStockUsage::REFERENCE, $usage->id, $usage->usage_number),
                $usage->purpose,
                $at,
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $batches
     * @param  array<string, SimItem>  $items
     * @param  array<string, SimStockLocation>  $locations
     */
    private function assertBalances(array $batches, array $items, array $locations): void
    {
        foreach ($batches as $row) {
            $actual = $this->batch($items[$row['item']], $locations[$row['location']], $row['batch'])->quantity;

            if ($actual !== (int) $row['quantity']) {
                throw new LogicException("Paket data tidak konsisten: saldo bets {$row['batch']} ({$row['item']}) di {$row['location']} menjadi {$actual}, seharusnya {$row['quantity']}.");
            }
        }
    }

    private function batch(SimItem $item, SimStockLocation $location, string $batchNumber): SimStockBatch
    {
        return SimStockBatch::query()
            ->where('sim_item_id', $item->id)
            ->where('sim_stock_location_id', $location->id)
            ->where('batch_number', $batchNumber)
            ->first() ?? throw new LogicException("Bets {$batchNumber} ({$item->code}) tidak ada di {$location->code}.");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        return array_values($payload[$key] ?? []);
    }
}
