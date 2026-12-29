<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status berkas kredensial: disiapkan & diajukan Bagian SDM (KR-1, KR-2), direkomendasikan Kepala Unit,
 * ditetapkan Pimpinan menjadi SPK. SPK lama yang tergantikan rekredensial berstatus "digantikan".
 */
enum CredentialStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Recommended = 'recommended';
    case Returned = 'returned';
    case Established = 'established';
    case Rejected = 'rejected';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu rekomendasi',
            self::Recommended => 'Menunggu penetapan',
            self::Returned => 'Dikembalikan',
            self::Established => 'SPK ditetapkan',
            self::Rejected => 'Ditolak',
            self::Superseded => 'Digantikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Recommended => 'info',
            self::Returned => 'warning',
            self::Established => 'success',
            self::Rejected => 'danger',
            self::Superseded => 'gray',
        };
    }
}
