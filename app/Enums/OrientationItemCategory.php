<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kelompok kegiatan orientasi: umum (dicentang Bagian SDM) atau unit (dicentang Kepala Unit).
 */
enum OrientationItemCategory: string
{
    use HasOptions;

    case General = 'general';
    case Unit = 'unit';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Orientasi umum',
            self::Unit => 'Orientasi unit',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::General => 'info',
            self::Unit => 'teal',
        };
    }
}
