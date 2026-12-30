<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status capaian indikator mutu (lembar Cara Pakai master Bu Arum): penyebut nol dengan data lengkap
 * = Tidak Berlaku; data belum lengkap / belum diukur = Belum Ada Data. Keduanya tidak dihitung 0%.
 */
enum MeasurementOutcome: string
{
    use HasOptions;

    case Achieved = 'achieved';
    case NotAchieved = 'not_achieved';
    case NotApplicable = 'not_applicable';
    case NoData = 'no_data';

    public function label(): string
    {
        return match ($this) {
            self::Achieved => 'Tercapai',
            self::NotAchieved => 'Tidak tercapai',
            self::NotApplicable => 'Tidak Berlaku',
            self::NoData => 'Belum Ada Data',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Achieved => 'success',
            self::NotAchieved => 'danger',
            self::NotApplicable => 'gray',
            self::NoData => 'warning',
        };
    }

    public function hasResult(): bool
    {
        return in_array($this, [self::Achieved, self::NotAchieved], true);
    }
}
