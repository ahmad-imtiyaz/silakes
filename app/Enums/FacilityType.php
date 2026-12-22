<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis fasilitas simulasi.
 */
enum FacilityType: string
{
    use HasOptions;

    case Hospital = 'hospital';
    case Puskesmas = 'puskesmas';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Hospital => 'Rumah Sakit',
            self::Puskesmas => 'Puskesmas',
            self::Both => 'RS & Puskesmas',
        };
    }
}
