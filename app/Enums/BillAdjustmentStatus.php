<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status koreksi rincian tagihan layanan (KTG-): diajukan Kasir, diputuskan Pemberi Persetujuan.
 */
enum BillAdjustmentStatus: string
{
    use HasOptions;

    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'info',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
