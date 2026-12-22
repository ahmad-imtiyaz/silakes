<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Cara presensi.
 */
enum AttendanceMethod: string
{
    use HasOptions;

    case Code = 'code';
    case Qr = 'qr';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Code => 'Kode',
            self::Qr => 'QR',
            self::Manual => 'Manual',
        };
    }
}
