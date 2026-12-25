<?php

namespace App\Support;

use App\Models\InventoryItem;
use App\Models\Unit;

/**
 * Kode inventaris berformat Lampiran 2: kode unit tanpa tanda hubung + nomor urut 3 digit (U03-001).
 * Alat tanpa unit memakai awalan LAB. Nomor tidak pernah dipakai ulang, termasuk alat yang sudah dihapus.
 */
final class InventoryCode
{
    public static function next(?Unit $unit): string
    {
        $prefix = $unit !== null ? str_replace('-', '', $unit->code) : 'LAB';

        $last = InventoryItem::withTrashed()->where('code', 'like', $prefix.'-%')->pluck('code')
            ->map(fn (string $code) => (int) substr($code, strlen($prefix) + 1))
            ->max() ?? 0;

        return $prefix.'-'.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }
}
