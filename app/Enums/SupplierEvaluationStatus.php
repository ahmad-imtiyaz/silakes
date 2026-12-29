<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status lembar evaluasi pemasok U-05C: disusun Petugas Pengadaan, disetujui Pemberi Persetujuan.
 */
enum SupplierEvaluationStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
