<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis catatan di log pertukaran data U-03 (semua ke penerima tiruan).
 */
enum ExchangeType: string
{
    use HasOptions;

    case VisitBundle = 'visit_bundle';
    case Eligibility = 'eligibility';

    public function label(): string
    {
        return match ($this) {
            self::VisitBundle => 'Kirim data kunjungan',
            self::Eligibility => 'Cek kepesertaan JKN',
        };
    }
}
