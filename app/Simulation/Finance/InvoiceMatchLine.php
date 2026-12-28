<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrderLine;

/**
 * Hasil pencocokan satu baris tagihan pemasok dengan baris pesanan dan penerimaannya.
 */
final readonly class InvoiceMatchLine
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(
        public SimPurchaseOrderLine $orderLine,
        public ?SimItem $item,
        public int $quantity,
        public float $unitPrice,
        public float $amount,
        public float $orderPrice,
        public int $orderedQuantity,
        public int $receivedQuantity,
        public int $invoicedElsewhere,
        public bool $priceOk,
        public bool $quantityOk,
        public array $problems,
    ) {}

    /** Jumlah yang masih boleh ditagih = diterima (lolos) − sudah ditagih di tagihan lain. */
    public function available(): int
    {
        return max(0, $this->receivedQuantity - $this->invoicedElsewhere);
    }

    public function isMatched(): bool
    {
        return $this->priceOk && $this->quantityOk;
    }
}
