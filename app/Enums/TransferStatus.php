<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status mutasi pegawai: disusun & diajukan Bagian SDM, ditetapkan Pimpinan, lalu berlaku pada tanggal efektif.
 */
enum TransferStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Established = 'established';
    case Rejected = 'rejected';
    case Applied = 'applied';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu penetapan',
            self::Established => 'Ditetapkan, menunggu tanggal efektif',
            self::Rejected => 'Ditolak',
            self::Applied => 'Berlaku',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Established => 'teal',
            self::Rejected => 'danger',
            self::Applied => 'success',
        };
    }
}
