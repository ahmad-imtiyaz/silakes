<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal tindak lanjut perbaikan (satu tabel untuk semua sumber, rancangan 21 tafsiran 7).
 */
enum QualityActionSource: string
{
    use HasOptions;

    case Measurement = 'measurement';
    case Incident = 'incident';
    case Rca = 'rca';
    case Finding = 'finding';
    case Risk = 'risk';
    case FmeaMode = 'fmea_mode';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Measurement => 'Indikator mutu',
            self::Incident => 'Insiden',
            self::Rca => 'RCA',
            self::Finding => 'Temuan audit',
            self::Risk => 'Register risiko',
            self::FmeaMode => 'FMEA',
            self::Manual => 'Manual',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Measurement => 'teal',
            self::Incident => 'danger',
            self::Rca => 'danger',
            self::Finding => 'warning',
            self::Risk => 'info',
            self::FmeaMode => 'sky',
            self::Manual => 'gray',
        };
    }
}
