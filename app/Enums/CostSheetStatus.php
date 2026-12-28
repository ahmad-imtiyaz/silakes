<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status lembar biaya layanan (LBY-): draf masih bisa diubah, final dibekukan beserta tarifnya.
 */
enum CostSheetStatus: string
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
            self::Draft => 'gray',
            self::Final => 'success',
        };
    }
}
