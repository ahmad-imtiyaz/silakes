<?php

namespace App\Simulation\Logistics;

/**
 * Dokumen sumber satu baris kartu stok, mis. penerimaan PNR-0001 atau permintaan PMT-0003.
 */
final readonly class StockReference
{
    public function __construct(
        public string $type,
        public int $id,
        public string $number,
    ) {}
}
