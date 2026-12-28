<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Cara cadangan dibuat (docs/erd/16-cadangan-pemulihan.md).
 */
enum BackupKind: string
{
    use HasOptions;

    case Manual = 'manual';
    case Scheduled = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Scheduled => 'Terjadwal',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Manual => 'info',
            self::Scheduled => 'gray',
        };
    }
}
