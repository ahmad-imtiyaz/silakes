<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kondisi fisik aset.
 */
enum AssetCondition: string
{
    use HasOptions;

    case Good = 'good';
    case MinorDamage = 'minor_damage';
    case MajorDamage = 'major_damage';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::MinorDamage => 'Rusak ringan',
            self::MajorDamage => 'Rusak berat',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Good => 'success',
            self::MinorDamage => 'warning',
            self::MajorDamage => 'danger',
        };
    }
}
