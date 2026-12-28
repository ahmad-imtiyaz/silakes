<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis cuti U-05A. Hanya cuti tahunan yang mengurangi jatah cuti (angka latihan di paket data).
 */
enum LeaveType: string
{
    use HasOptions;

    case Annual = 'annual';
    case Sick = 'sick';
    case Important = 'important';

    public function label(): string
    {
        return match ($this) {
            self::Annual => 'Cuti tahunan',
            self::Sick => 'Cuti sakit',
            self::Important => 'Cuti alasan penting',
        };
    }

    public function usesQuota(): bool
    {
        return $this === self::Annual;
    }
}
