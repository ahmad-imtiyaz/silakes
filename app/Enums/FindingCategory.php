<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kategori temuan audit.
 */
enum FindingCategory: string
{
    use HasOptions;

    case Major = 'major';
    case Minor = 'minor';
    case Observation = 'observation';

    public function label(): string
    {
        return match ($this) {
            self::Major => 'Mayor',
            self::Minor => 'Minor',
            self::Observation => 'Observasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Major => 'danger',
            self::Minor => 'warning',
            self::Observation => 'info',
        };
    }
}
