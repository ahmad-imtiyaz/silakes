<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Cara menelaah insiden: investigasi sederhana (Biru/Hijau) atau RCA (wajib Kuning/Merah).
 */
enum InvestigationKind: string
{
    use HasOptions;

    case Simple = 'simple';
    case Rca = 'rca';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Investigasi sederhana',
            self::Rca => 'RCA (analisis akar masalah)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Simple => 'info',
            self::Rca => 'warning',
        };
    }
}
