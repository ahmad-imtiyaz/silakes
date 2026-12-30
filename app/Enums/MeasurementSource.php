<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal angka pengukuran indikator mutu: diambil dari data aplikasi atau diisi manual.
 */
enum MeasurementSource: string
{
    use HasOptions;

    case Auto = 'auto';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Data aplikasi',
            self::Manual => 'Isian manual',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Auto => 'info',
            self::Manual => 'gray',
        };
    }
}
