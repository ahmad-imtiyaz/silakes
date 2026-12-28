<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kategori barang (dokumen Bu Arum: "perbekalan farmasi, bahan medis habis pakai, dan logistik umum").
 */
enum ItemCategory: string
{
    use HasOptions;

    case Pharmacy = 'pharmacy';
    case Bmhp = 'bmhp';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Pharmacy => 'Farmasi',
            self::Bmhp => 'BMHP',
            self::General => 'Umum',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pharmacy => 'info',
            self::Bmhp => 'teal',
            self::General => 'gray',
        };
    }

    /** Gudang yang menyimpan barang kategori ini: farmasi & BMHP di Gudang Farmasi, umum di Gudang Umum. */
    public function warehouseCategory(): WarehouseCategory
    {
        return match ($this) {
            self::Pharmacy, self::Bmhp => WarehouseCategory::Pharmacy,
            self::General => WarehouseCategory::General,
        };
    }
}
