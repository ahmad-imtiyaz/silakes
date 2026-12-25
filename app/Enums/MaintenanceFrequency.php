<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Frekuensi pemeliharaan berkala (Panduan Bab 7.2: tiap semester, minimal 2× setahun, tiap tahun anggaran).
 */
enum MaintenanceFrequency: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Tiap bulan',
            self::Quarterly => 'Tiap 3 bulan',
            self::Semiannual => 'Tiap semester (2× setahun)',
            self::Yearly => 'Tiap tahun anggaran',
        };
    }

    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semiannual => 6,
            self::Yearly => 12,
        };
    }
}
