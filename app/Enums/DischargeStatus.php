<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status pulang rawat inap.
 */
enum DischargeStatus: string
{
    use HasOptions;

    case Recovered = 'recovered';
    case Referred = 'referred';
    case OwnRequest = 'own_request';
    case Deceased = 'deceased';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Recovered => 'Sembuh/Perbaikan',
            self::Referred => 'Dirujuk',
            self::OwnRequest => 'Atas permintaan sendiri',
            self::Deceased => 'Meninggal',
            self::Other => 'Lainnya',
        };
    }
}
