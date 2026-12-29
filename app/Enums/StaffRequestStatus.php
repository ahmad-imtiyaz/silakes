<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status permintaan tenaga (PTK-): disusun Bagian SDM, disetujui Pimpinan (lowongan dibuka),
 * hasil seleksi diajukan Bagian SDM lalu disetujui Pimpinan (pelamar diterima menjadi pegawai baru).
 */
enum StaffRequestStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Open = 'open';
    case Rejected = 'rejected';
    case ResultSubmitted = 'result_submitted';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu persetujuan',
            self::Open => 'Lowongan dibuka',
            self::Rejected => 'Ditolak',
            self::ResultSubmitted => 'Hasil seleksi menunggu persetujuan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Open => 'teal',
            self::Rejected => 'danger',
            self::ResultSubmitted => 'warning',
            self::Completed => 'success',
            self::Cancelled => 'gray',
        };
    }
}
