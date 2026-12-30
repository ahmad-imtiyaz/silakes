<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status isian pengukuran indikator mutu: draf (bisa diubah) atau tervalidasi Tim Mutu (dibekukan).
 */
enum MeasurementStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Validated = 'validated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Validated => 'Tervalidasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Validated => 'success',
        };
    }
}
