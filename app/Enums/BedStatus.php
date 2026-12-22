<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status tempat tidur.
 */
enum BedStatus: string
{
    use HasOptions;

    case Available = 'available';
    case Occupied = 'occupied';
    case Cleaning = 'cleaning';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Kosong',
            self::Occupied => 'Terisi',
            self::Cleaning => 'Dibersihkan',
            self::Blocked => 'Diblokir',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Occupied => 'info',
            self::Cleaning => 'warning',
            self::Blocked => 'gray',
        };
    }
}
