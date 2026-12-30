<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis insiden keselamatan pasien (pola Permenkes 11/2017, skala latihan; rancangan 21 tafsiran 5).
 */
enum IncidentType: string
{
    use HasOptions;

    case Knc = 'knc';
    case Ktc = 'ktc';
    case Ktd = 'ktd';
    case Sentinel = 'sentinel';
    case Kpc = 'kpc';

    public function label(): string
    {
        return match ($this) {
            self::Knc => 'KNC – Kejadian Nyaris Cedera',
            self::Ktc => 'KTC – Kejadian Tidak Cedera',
            self::Ktd => 'KTD – Kejadian Tidak Diharapkan',
            self::Sentinel => 'Sentinel',
            self::Kpc => 'KPC – Kondisi Potensial Cedera',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Knc => 'sky',
            self::Ktc => 'info',
            self::Ktd => 'warning',
            self::Sentinel => 'danger',
            self::Kpc => 'gray',
        };
    }
}
