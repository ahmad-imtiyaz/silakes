<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis mutasi pegawai (MPG-): rotasi = pindah unit; promosi; penyesuaian jabatan.
 */
enum TransferKind: string
{
    use HasOptions;

    case Rotation = 'rotation';
    case Promotion = 'promotion';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Rotation => 'Rotasi (pindah unit)',
            self::Promotion => 'Promosi',
            self::Adjustment => 'Penyesuaian jabatan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Rotation => 'info',
            self::Promotion => 'success',
            self::Adjustment => 'teal',
        };
    }
}
