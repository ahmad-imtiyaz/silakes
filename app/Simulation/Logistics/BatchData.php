<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimStockBatch;
use Carbon\CarbonInterface;

/**
 * Identitas satu bets saat stok masuk: nomor bets, kedaluwarsa, harga satuan, tanggal masuk (untuk FIFO).
 */
final readonly class BatchData
{
    public function __construct(
        public string $batchNumber,
        public ?CarbonInterface $expiresOn,
        public float $unitCost,
        public CarbonInterface $receivedAt,
    ) {}

    /** Bets yang sama saat pindah lokasi (kirim gudang → unit): identitasnya ikut. */
    public static function fromBatch(SimStockBatch $batch): self
    {
        return new self($batch->batch_number, $batch->expires_on, (float) $batch->unit_cost, $batch->received_at);
    }
}
