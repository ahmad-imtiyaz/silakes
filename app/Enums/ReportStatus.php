<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status laporan.
 */
enum ReportStatus: string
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

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Final => 'success',
        };
    }
}
