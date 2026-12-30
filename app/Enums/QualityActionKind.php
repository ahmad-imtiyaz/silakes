<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis tindak lanjut perbaikan.
 */
enum QualityActionKind: string
{
    use HasOptions;

    case Corrective = 'corrective';
    case Preventive = 'preventive';

    public function label(): string
    {
        return match ($this) {
            self::Corrective => 'Korektif',
            self::Preventive => 'Pencegahan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Corrective => 'warning',
            self::Preventive => 'info',
        };
    }
}
