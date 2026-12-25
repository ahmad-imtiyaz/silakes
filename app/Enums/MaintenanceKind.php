<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis catatan pemeliharaan.
 */
enum MaintenanceKind: string
{
    use HasOptions;

    case Routine = 'routine';
    case Repair = 'repair';

    public function label(): string
    {
        return match ($this) {
            self::Routine => 'Pemeliharaan berkala',
            self::Repair => 'Perbaikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Routine => 'info',
            self::Repair => 'warning',
        };
    }
}
