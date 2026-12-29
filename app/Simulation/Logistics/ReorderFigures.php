<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimItem;

/**
 * Rincian rumus titik pesan ulang satu barang (lihat ReorderPlanner).
 */
final readonly class ReorderFigures
{
    public function __construct(
        public SimItem $item,
        public int $stockOnHand,
        public int $inProcess,
        public int $usage,
        public int $leadTimeDays,
        public int $minStock,
        public int $maxStock,
        public int $reorderPoint,
        public bool $reached,
        public int $suggestedQuantity,
    ) {}

    /** Stok layak + dalam proses. */
    public function available(): int
    {
        return $this->stockOnHand + $this->inProcess;
    }

    /** Pemakaian rata-rata per hari (untuk ditampilkan). */
    public function dailyUsage(): float
    {
        return round($this->usage / ReorderPlanner::USAGE_WINDOW_DAYS, 2);
    }

    /** Petunjuk rumus, mis. "40 + ⌈6 × 5 ÷ 30⌉ = 41". */
    public function formula(): string
    {
        return "{$this->minStock} + ⌈{$this->usage} × {$this->leadTimeDays} ÷ ".ReorderPlanner::USAGE_WINDOW_DAYS."⌉ = {$this->reorderPoint}";
    }

    /**
     * Isian baris rencana.
     *
     * @return array<string, int>
     */
    public function lineValues(): array
    {
        return [
            'stock_on_hand' => $this->stockOnHand,
            'consumption' => $this->usage,
            'unit_proposal' => 0,
            'in_process' => $this->inProcess,
            'lead_time_days' => $this->leadTimeDays,
            'reorder_point' => $this->reorderPoint,
            'max_stock' => $this->maxStock,
            'min_stock' => $this->minStock,
            'calculated_quantity' => $this->reached ? $this->suggestedQuantity : 0,
        ];
    }
}
