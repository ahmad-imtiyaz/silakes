<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal data presensi: "mesin presensi" tiruan dari paket data, atau dicatat manual Bagian SDM.
 */
enum AttendanceSource: string
{
    use HasOptions;

    case Machine = 'machine';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Machine => 'Mesin presensi (tiruan)',
            self::Manual => 'Dicatat manual',
        };
    }
}
