<?php

namespace App\Simulation\Hr;

/**
 * Keadaan versi uraian jabatan yang sudah disetujui, menurut tanggal berlaku.
 */
enum JobDescriptionState: string
{
    case Current = 'current';
    case Upcoming = 'upcoming';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Current => 'Berlaku',
            self::Upcoming => 'Akan berlaku',
            self::Superseded => 'Digantikan versi baru',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Current => 'success',
            self::Upcoming => 'info',
            self::Superseded => 'gray',
        };
    }
}
