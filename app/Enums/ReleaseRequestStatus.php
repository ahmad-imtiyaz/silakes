<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status permintaan salinan RME.
 */
enum ReleaseRequestStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Released => 'Dirilis',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'info',
            self::Rejected => 'danger',
            self::Released => 'success',
        };
    }
}
