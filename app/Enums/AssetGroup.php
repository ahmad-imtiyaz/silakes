<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kelompok aset fiktif U-05C (Tahap 3, rancangan 18 bagian E).
 */
enum AssetGroup: string
{
    use HasOptions;

    case Medical = 'medical';
    case Office = 'office';
    case Furniture = 'furniture';

    public function label(): string
    {
        return match ($this) {
            self::Medical => 'Alat kesehatan',
            self::Office => 'Peralatan kantor',
            self::Furniture => 'Mebel',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Medical => 'info',
            self::Office => 'gray',
            self::Furniture => 'gray',
        };
    }
}
