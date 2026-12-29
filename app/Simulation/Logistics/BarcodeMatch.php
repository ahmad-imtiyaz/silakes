<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use Illuminate\Support\Collection;

/**
 * Hasil membaca satu kode batang di ruang simulasi (lihat BarcodeResolver).
 */
final readonly class BarcodeMatch
{
    public const ITEM = 'item';

    public const BATCH = 'batch';

    /**
     * @param  Collection<int, SimStockBatch>  $batches  bets dengan nomor itu di semua lokasi (kosong untuk kode barang)
     */
    public function __construct(
        public string $type,
        public string $code,
        public SimItem $item,
        public ?string $batchNumber = null,
        public Collection $batches = new Collection,
    ) {}

    public function isBatch(): bool
    {
        return $this->type === self::BATCH;
    }
}
