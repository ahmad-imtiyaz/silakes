<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Alasan penghapusan aset.
 */
enum AssetDisposalReason: string
{
    use HasOptions;

    case MajorDamage = 'major_damage';
    case Lost = 'lost';
    case Obsolete = 'obsolete';

    public function label(): string
    {
        return match ($this) {
            self::MajorDamage => 'Rusak berat',
            self::Lost => 'Hilang',
            self::Obsolete => 'Usang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MajorDamage => 'danger',
            self::Lost => 'warning',
            self::Obsolete => 'gray',
        };
    }
}
