<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status buku per bulan: terbuka, laporan diajukan untuk ditetapkan, atau ditutup (laporan final
 * dibekukan, jurnal baru ke bulan itu ditolak). Penetapan & tutup buku dibangun di langkah 24-4.
 */
enum AccountingPeriodStatus: string
{
    use HasOptions;

    case Open = 'open';
    case Submitted = 'submitted';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Submitted => 'Diajukan',
            self::Closed => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::Submitted => 'warning',
            self::Closed => 'success',
        };
    }
}
