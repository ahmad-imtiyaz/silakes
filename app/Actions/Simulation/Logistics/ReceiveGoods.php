<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimPurchaseOrderLine;
use App\Simulation\Logistics\AssetRegistrar;
use App\Simulation\Logistics\BatchData;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

/**
 * Petugas gudang menerima barang dari pemasok (dokumen Bu Arum: "Cocokkan barang dengan pesanan.
 * Verifikasi kuantitas dan kondisi. Catat bets dan kedaluwarsa jika berlaku. Tambah stok hanya
 * untuk jumlah yang diterima dan lolos").
 *
 * Penerimaan selalu dari pesanan. Satu baris pesanan boleh diterima dalam beberapa bets.
 * Barang tanpa kedaluwarsa memakai nomor penerimaan sebagai nomor bets (untuk FIFO).
 * Barang bertanda aset (Tahap 3) tidak menambah kartu stok: jumlah lolos membentuk aset `AST-` satu per unit.
 */
class ReceiveGoods
{
    public function __construct(private SimContext $sim, private StockLedger $ledger, private AssetRegistrar $assets) {}

    /**
     * Jumlah dalam satuan dasar.
     *
     * @param  list<array{line_id: int, delivered: int, accepted: int, condition_note?: ?string, batch_number?: ?string, expires_on?: ?string}>  $entries
     */
    public function handle(SimPurchaseOrder $order, array $entries, ?string $deliveryNote = null, ?string $notes = null): SimGoodsReceipt
    {
        $this->sim->assertInWorkspace($order);
        LogisticsRules::authorizeAt($this->sim, $order->location);

        return DB::transaction(function () use ($order, $entries, $deliveryNote, $notes): SimGoodsReceipt {
            $order = SimPurchaseOrder::query()->with(['lines.item', 'location', 'supplier'])->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->isOpen()) {
                throw new BusinessRuleException("Pesanan {$order->po_number} berstatus {$order->status->label()}, jadi barangnya tidak bisa diterima lagi.");
            }

            $rows = $this->validated($order, $entries);
            $workspace = $this->sim->workspace();

            $receipt = SimGoodsReceipt::query()->create([
                'sim_facility_id' => $order->sim_facility_id,
                'receipt_number' => $this->sim->numbers->logisticsNumber($workspace, 'PNR'),
                'sim_purchase_order_id' => $order->id,
                'sim_stock_location_id' => $order->sim_stock_location_id,
                'delivery_note' => LogisticsRules::text($deliveryNote),
                'received_at' => now(),
                'received_by' => auth()->id(),
                'receiver_sim_role' => $this->sim->current->role()?->value,
                'notes' => LogisticsRules::text($notes),
            ]);
            $reference = new StockReference(SimGoodsReceipt::REFERENCE, $receipt->id, $receipt->receipt_number);
            $assetNumbers = [];

            foreach ($rows as $row) {
                $line = $row['line'];
                $isAsset = $line->item->is_asset;
                $batchNumber = $isAsset ? null : ($row['batch_number'] ?? ($row['accepted'] > 0 ? $receipt->receipt_number : null));

                $receiptLine = SimGoodsReceiptLine::query()->create([
                    'sim_goods_receipt_id' => $receipt->id,
                    'sim_purchase_order_line_id' => $line->id,
                    'sim_item_id' => $line->sim_item_id,
                    'delivered_quantity' => $row['delivered'],
                    'accepted_quantity' => $row['accepted'],
                    'rejected_quantity' => $row['delivered'] - $row['accepted'],
                    'condition_note' => $row['condition_note'],
                    'batch_number' => $batchNumber,
                    'expires_on' => $row['expires_on']?->toDateString(),
                    'unit_cost' => $line->unit_price,
                ]);

                if ($isAsset && $row['accepted'] > 0) {
                    foreach ($this->assets->fromReceipt($workspace, $receiptLine, $line->item, $order->location, $row['accepted'], (float) $line->unit_price, $receipt->received_at) as $asset) {
                        $assetNumbers[] = $asset->asset_number;
                    }

                    continue;
                }

                if ($row['accepted'] > 0 && $batchNumber !== null) {
                    $this->ledger->stockIn(
                        $line->item,
                        $order->location,
                        new BatchData($batchNumber, $row['expires_on'], (float) $line->unit_price, now()),
                        $row['accepted'],
                        StockMovementType::Receipt,
                        $reference,
                        "Dari {$order->supplier->name} ({$order->po_number})",
                    );
                }
            }

            $acceptedPerLine = [];
            foreach ($rows as $row) {
                $acceptedPerLine[$row['line']->id] = ($acceptedPerLine[$row['line']->id] ?? 0) + $row['accepted'];
            }
            foreach ($order->lines->whereIn('id', array_keys($acceptedPerLine)) as $line) {
                $line->update(['received_quantity' => $line->received_quantity + $acceptedPerLine[$line->id]]);
            }

            $order->load('lines');
            $remaining = $order->lines->sum(fn (SimPurchaseOrderLine $line) => $line->remaining());
            $received = $order->lines->sum('received_quantity');
            $order->update(['status' => match (true) {
                $remaining === 0 => PurchaseOrderStatus::Completed,
                $received > 0 => PurchaseOrderStatus::Partial,
                default => PurchaseOrderStatus::Ordered,
            }]);

            $accepted = (int) collect($rows)->sum('accepted');
            $rejected = (int) collect($rows)->sum(fn (array $row) => $row['delivered'] - $row['accepted']);

            $this->sim->activity->log('goods_received', "Menerima barang {$receipt->receipt_number} dari pesanan {$order->po_number}", $receipt, [
                'po_number' => $order->po_number,
                'accepted' => $accepted,
                'rejected' => $rejected,
                'order_status' => $order->status->value,
                ...($assetNumbers === [] ? [] : ['assets' => $assetNumbers]),
            ]);

            return $receipt;
        });
    }

    /**
     * @param  list<array{line_id: int, delivered: int, accepted: int, condition_note?: ?string, batch_number?: ?string, expires_on?: ?string}>  $entries
     * @return list<array{line: SimPurchaseOrderLine, delivered: int, accepted: int, condition_note: ?string, batch_number: ?string, expires_on: ?CarbonImmutable}>
     */
    private function validated(SimPurchaseOrder $order, array $entries): array
    {
        $lines = $order->lines->keyBy('id');
        $rows = [];
        $acceptedPerLine = [];

        foreach ($entries as $entry) {
            $delivered = (int) $entry['delivered'];
            $accepted = (int) $entry['accepted'];

            if ($delivered === 0 && $accepted === 0) {
                continue;
            }

            $line = $lines->get((int) $entry['line_id']) ?? throw new BusinessRuleException('Barang yang diterima tidak ada di pesanan ini.');
            $item = $line->item;

            if ($delivered < 0 || $accepted < 0) {
                throw new BusinessRuleException("{$item->name}: jumlah tidak boleh negatif.");
            }

            if ($accepted > $delivered) {
                throw new BusinessRuleException("{$item->name}: jumlah lolos tidak boleh melebihi jumlah yang datang.");
            }

            $condition = LogisticsRules::text($entry['condition_note'] ?? null);

            if ($delivered > $accepted && $condition === null) {
                throw new BusinessRuleException("{$item->name}: tulis kondisi atau alasan untuk {$item->quantityLabel($delivered - $accepted)} yang ditolak.");
            }

            $batchNumber = null;
            $expiresOn = null;

            if ($item->is_asset && $accepted > AssetRegistrar::MAX_PER_LINE) {
                throw new BusinessRuleException("{$item->name}: satu baris penerimaan barang aset paling banyak ".AssetRegistrar::MAX_PER_LINE.' unit.');
            }

            if ($item->has_expiry && ! $item->is_asset && $accepted > 0) {
                $batchNumber = strtoupper((string) LogisticsRules::text($entry['batch_number'] ?? null));

                if ($batchNumber === '') {
                    throw new BusinessRuleException("{$item->name}: nomor bets wajib diisi karena barang ini berkedaluwarsa.");
                }

                $expiresOn = $this->date($entry['expires_on'] ?? null, $item->name);

                if ($expiresOn->lte(CarbonImmutable::today())) {
                    throw new BusinessRuleException("{$item->name}: bets {$batchNumber} sudah kedaluwarsa ({$expiresOn->translatedFormat('d M Y')}). Barang kedaluwarsa tidak boleh lolos; catat sebagai ditolak.");
                }
            }

            $acceptedPerLine[$line->id] = ($acceptedPerLine[$line->id] ?? 0) + $accepted;
            $rows[] = [
                'line' => $line,
                'delivered' => $delivered,
                'accepted' => $accepted,
                'condition_note' => $condition,
                'batch_number' => $batchNumber,
                'expires_on' => $expiresOn,
            ];
        }

        if ($rows === []) {
            throw new BusinessRuleException('Isi jumlah barang yang datang, minimal untuk satu baris pesanan.');
        }

        foreach ($acceptedPerLine as $lineId => $total) {
            $line = $lines->get($lineId);

            if ($line !== null && $total > $line->remaining()) {
                throw new BusinessRuleException("{$line->item->name}: jumlah lolos ({$line->item->quantityLabel($total)}) melebihi sisa pesanan ({$line->item->quantityLabel($line->remaining())}). Kelebihan barang dicatat sebagai ditolak.");
            }
        }

        return $rows;
    }

    private function date(?string $value, string $itemName): CarbonImmutable
    {
        $value = LogisticsRules::text($value);

        if ($value === null) {
            throw new BusinessRuleException("{$itemName}: tanggal kedaluwarsa wajib diisi karena barang ini berkedaluwarsa.");
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (InvalidFormatException) {
            throw new BusinessRuleException("{$itemName}: tanggal kedaluwarsa tidak valid.");
        }
    }
}
