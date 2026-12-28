<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status satu kali impor U-03: masih di area pemeriksaan awal, atau sudah diverifikasi (terkunci).
 */
enum ImportStatus: string
{
    use HasOptions;

    case Review = 'review';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Review => 'Pemeriksaan awal',
            self::Final => 'Final',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Review => 'warning',
            self::Final => 'success',
        };
    }
}
