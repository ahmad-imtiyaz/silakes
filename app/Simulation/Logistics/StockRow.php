<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Satu baris halaman Stok: satu barang di satu lokasi, beserta bets dan peringatannya.
 */
final readonly class StockRow
{
    /**
     * @param  Collection<int, SimStockBatch>  $batches  bets yang masih bersaldo, urut FEFO/FIFO
     * @param  list<string>  $warnings  kunci StockOverview::WARNINGS
     */
    public function __construct(
        public SimItem $item,
        public SimStockLocation $location,
        public int $balance,
        public int $available,
        public float $value,
        public Collection $batches,
        public ?CarbonInterface $nearestExpiry,
        public array $warnings,
    ) {}

    public function has(string $warning): bool
    {
        return in_array($warning, $this->warnings, true);
    }
}
