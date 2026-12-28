<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis wilayah kerja Puskesmas (U-06): desa atau kelurahan.
 */
enum RegionType: string
{
    use HasOptions;

    case Village = 'village';
    case UrbanVillage = 'urban_village';

    public function label(): string
    {
        return match ($this) {
            self::Village => 'Desa',
            self::UrbanVillage => 'Kelurahan',
        };
    }
}
