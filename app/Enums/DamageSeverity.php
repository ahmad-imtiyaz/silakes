<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tingkat kerusakan yang dilaporkan pengguna.
 */
enum DamageSeverity: string
{
    use HasOptions;

    case Minor = 'minor';
    case Major = 'major';

    public function label(): string
    {
        return match ($this) {
            self::Minor => 'Rusak ringan (masih bisa dipakai)',
            self::Major => 'Rusak berat (tidak bisa dipakai)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Minor => 'Ringan',
            self::Major => 'Berat',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Minor => 'warning',
            self::Major => 'danger',
        };
    }
}
