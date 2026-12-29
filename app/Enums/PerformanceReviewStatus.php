<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status lembar penilaian kinerja (PKP-): disusun Kepala Unit, diajukan ke pegawai, ditanggapi Pegawai,
 * ditetapkan atau dikembalikan Bagian SDM.
 */
enum PerformanceReviewStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Responded = 'responded';
    case Finalized = 'finalized';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu tanggapan pegawai',
            self::Responded => 'Menunggu penetapan',
            self::Finalized => 'Ditetapkan',
            self::Returned => 'Dikembalikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Responded => 'info',
            self::Finalized => 'success',
            self::Returned => 'warning',
        };
    }
}
