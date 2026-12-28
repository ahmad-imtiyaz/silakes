<?php

namespace App\Simulation\Billing;

use App\Enums\ServiceCategory;
use App\Models\Simulation\SimBillItem;

/**
 * Satu kelompok komponen tagihan (per jenis layanan) beserta subtotalnya.
 */
final class BillComponentGroup
{
    /**
     * @param  list<SimBillItem>  $items
     */
    public function __construct(
        public readonly ?ServiceCategory $category,
        public readonly array $items,
    ) {}

    public function label(): string
    {
        return $this->category?->label() ?? 'Lainnya';
    }

    public function subtotal(): float
    {
        return round(array_sum(array_map(fn (SimBillItem $item) => (float) $item->amount, $this->items)), 2);
    }
}
