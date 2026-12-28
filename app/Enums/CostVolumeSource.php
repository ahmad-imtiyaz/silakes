<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal volume layanan di lembar biaya: dihitung dari layanan selesai U-01 atau diisi manual.
 */
enum CostVolumeSource: string
{
    use HasOptions;

    case Services = 'services';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Services => 'Layanan selesai (U-01)',
            self::Manual => 'Diisi manual',
        };
    }
}
