<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimPurchaseOrderLine;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierInvoice;
use Carbon\CarbonImmutable;

/**
 * Tagihan masuk tiruan dari pemasok fiktif (paket data, ✅ Keputusan 4 rancangan 12): belum menjadi
 * data workspace sampai dicatat Bagian Keuangan.
 */
final readonly class IncomingSupplierInvoice
{
    /**
     * @param  list<array{item: ?SimItem, order_line: ?SimPurchaseOrderLine, quantity: int, unit_price: float, amount: float}>  $lines
     */
    public function __construct(
        public string $number,
        public ?SimSupplier $supplier,
        public ?SimPurchaseOrder $order,
        public string $orderNumber,
        public CarbonImmutable $date,
        public CarbonImmutable $dueDate,
        public string $notes,
        public array $lines,
        public ?SimSupplierInvoice $recorded,
    ) {}

    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'amount')), 2);
    }

    /** Sudah dicatat di register tagihan (lihat status pencatatan terakhirnya). */
    public function isRecorded(): bool
    {
        return $this->recorded !== null;
    }

    /**
     * Isian awal formulir pencatatan: id baris pesanan => jumlah & harga yang ditagih.
     *
     * @return array<int, array{quantity: int, unit_price: float}>
     */
    public function formLines(): array
    {
        $lines = [];

        foreach ($this->lines as $line) {
            if ($line['order_line'] !== null) {
                $lines[$line['order_line']->id] = ['quantity' => $line['quantity'], 'unit_price' => $line['unit_price']];
            }
        }

        return $lines;
    }
}
