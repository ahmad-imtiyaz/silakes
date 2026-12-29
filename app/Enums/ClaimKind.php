<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis berkas klaim: reguler (kunjungan pertama kali diklaim) atau susulan (kunjungan pending yang sudah dibereskan).
 */
enum ClaimKind: string
{
    use HasOptions;

    case Regular = 'regular';
    case Resubmission = 'resubmission';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Reguler',
            self::Resubmission => 'Susulan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Regular => 'info',
            self::Resubmission => 'teal',
        };
    }
}
