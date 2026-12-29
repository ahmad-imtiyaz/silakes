<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis rawat tarif paket latihan: rawat jalan (termasuk IGD yang tidak dirawat) atau rawat inap.
 */
enum ClaimCareType: string
{
    use HasOptions;

    case Outpatient = 'outpatient';
    case Inpatient = 'inpatient';

    public function label(): string
    {
        return match ($this) {
            self::Outpatient => 'Rawat jalan',
            self::Inpatient => 'Rawat inap',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Outpatient => 'info',
            self::Inpatient => 'teal',
        };
    }
}
