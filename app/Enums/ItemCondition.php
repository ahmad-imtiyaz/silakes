<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kondisi alat lab (Lampiran 2).
 */
enum ItemCondition: string
{
    use HasOptions;

    case Good = 'good';
    case MinorDamage = 'minor_damage';
    case MajorDamage = 'major_damage';
    case InService = 'in_service';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::MinorDamage => 'Rusak ringan',
            self::MajorDamage => 'Rusak berat',
            self::InService => 'Diperbaiki',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Good => 'success',
            self::MinorDamage => 'warning',
            self::MajorDamage => 'danger',
            self::InService => 'info',
        };
    }
}
