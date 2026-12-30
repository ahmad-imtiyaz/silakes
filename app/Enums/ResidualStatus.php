<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Keadaan nilai risiko residual: perkiraan (mitigasi belum selesai) atau dinilai ulang setelah semua tindakan ditutup efektif.
 */
enum ResidualStatus: string
{
    use HasOptions;

    case Estimated = 'estimated';
    case Assessed = 'assessed';

    public function label(): string
    {
        return match ($this) {
            self::Estimated => 'Perkiraan',
            self::Assessed => 'Dinilai ulang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Estimated => 'warning',
            self::Assessed => 'success',
        };
    }
}
