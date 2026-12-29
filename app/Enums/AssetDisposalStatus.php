<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status pengajuan penghapusan aset: diajukan Petugas Gudang Umum, diputuskan Pemberi Persetujuan.
 */
enum AssetDisposalStatus: string
{
    use HasOptions;

    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
