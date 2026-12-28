<?php

namespace App\Simulation\Billing;

use App\Enums\ServiceCategory;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillItem;

/**
 * Rincian tagihan dikelompokkan per jenis layanan dengan subtotal (✅ Keputusan 1 rancangan 12:
 * "pisahkan komponen bila diperlukan" = per kategori jenis layanan). Hanya tampilan; total tagihan
 * tidak berubah.
 */
class BillComponents
{
    /**
     * @return list<BillComponentGroup>
     */
    public static function group(SimBill $bill): array
    {
        $bill->loadMissing('items.visitService.serviceType');

        $groups = [];
        foreach ($bill->items as $item) {
            $key = $item->visitService?->serviceType?->category->value ?? 'other';
            $groups[$key][] = $item;
        }

        $ordered = [];
        foreach ([...ServiceCategory::cases(), null] as $category) {
            $key = $category->value ?? 'other';
            if (isset($groups[$key])) {
                /** @var list<SimBillItem> $items */
                $items = $groups[$key];
                $ordered[] = new BillComponentGroup($category, $items);
            }
        }

        return $ordered;
    }
}
