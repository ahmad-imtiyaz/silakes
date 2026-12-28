<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Sumber angka penyebut indikator program U-06 (keputusan user 29 Des 2026: dipilih per indikator).
 */
enum DenominatorSource: string
{
    use HasOptions;

    /** Jumlah orang aktif di register sasaran (pengenal SAS-). */
    case Registered = 'registered';

    /** Angka sasaran di tabel sasaran profil wilayah untuk tahun periode. */
    case Estimate = 'estimate';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Sasaran terdaftar (register sasaran)',
            self::Estimate => 'Angka sasaran profil wilayah',
        };
    }
}
