<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis jejaring Puskesmas di wilayah kerja (U-06): Posyandu, Puskesmas Pembantu, Poskesdes, lainnya.
 */
enum NetworkUnitType: string
{
    use HasOptions;

    case Posyandu = 'posyandu';
    case Pustu = 'pustu';
    case Poskesdes = 'poskesdes';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Posyandu => 'Posyandu',
            self::Pustu => 'Puskesmas Pembantu',
            self::Poskesdes => 'Poskesdes',
            self::Other => 'Jejaring lain',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Posyandu => 'home',
            self::Pustu => 'building-storefront',
            self::Poskesdes => 'building-office',
            self::Other => 'map-pin',
        };
    }
}
