<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status pengajuan cuti (CT-) dan lembur (LB-): diajukan Pegawai, diputuskan Kepala Unit.
 * Pengajuan yang sudah diputuskan tidak diubah.
 */
enum HrRequestStatus: string
{
    use HasOptions;

    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu persetujuan',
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
