<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis checklist lab.
 */
enum ChecklistType: string
{
    use HasOptions;

    case Readiness = 'readiness';
    case Closing = 'closing';
    case K3 = 'k3';

    public function label(): string
    {
        return match ($this) {
            self::Readiness => 'Kesiapan',
            self::Closing => 'Penutupan',
            self::K3 => 'K3',
        };
    }
}
