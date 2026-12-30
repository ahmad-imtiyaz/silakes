<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status lembar FMEA.
 */
enum FmeaStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Final => 'Final',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Final => 'success',
        };
    }
}
