<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis kegiatan pelatihan.
 */
enum TrainingKind: string
{
    use HasOptions;

    case Internal = 'internal';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal',
            self::External => 'Eksternal',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Internal => 'info',
            self::External => 'teal',
        };
    }
}
