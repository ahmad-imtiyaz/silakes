<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal admisi rawat inap.
 */
enum AdmissionEntrySource: string
{
    use HasOptions;

    case FromVisit = 'from_visit';
    case Direct = 'direct';

    public function label(): string
    {
        return match ($this) {
            self::FromVisit => 'Dari kunjungan',
            self::Direct => 'Masuk langsung',
        };
    }
}
