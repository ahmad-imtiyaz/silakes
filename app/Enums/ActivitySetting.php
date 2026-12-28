<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tempat kegiatan program U-06: dalam gedung (poli Puskesmas) atau luar gedung (Posyandu, desa).
 */
enum ActivitySetting: string
{
    use HasOptions;

    case Inside = 'inside';
    case Outside = 'outside';

    public function label(): string
    {
        return match ($this) {
            self::Inside => 'Dalam gedung',
            self::Outside => 'Luar gedung',
        };
    }
}
