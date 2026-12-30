<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status audit kelayakan lab (Lampiran 1).
 */
enum LabAuditStatus: string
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
