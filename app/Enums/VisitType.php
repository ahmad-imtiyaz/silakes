<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis kunjungan.
 */
enum VisitType: string
{
    use HasOptions;

    case Outpatient = 'outpatient';
    case Emergency = 'emergency';
    case Inpatient = 'inpatient';

    public function label(): string
    {
        return match ($this) {
            self::Outpatient => 'Rawat Jalan',
            self::Emergency => 'Gawat Darurat',
            self::Inpatient => 'Rawat Inap',
        };
    }
}
