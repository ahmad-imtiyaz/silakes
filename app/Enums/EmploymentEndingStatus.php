<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status akhir masa kerja: diajukan, ditetapkan Pimpinan, lalu selesai setelah daftar periksa keluar lengkap
 * (surat keterangan kerja SKK- terbit). Pegawai nonaktif sesudah hari kerja terakhir.
 */
enum EmploymentEndingStatus: string
{
    use HasOptions;

    case Submitted = 'submitted';
    case Established = 'established';
    case Rejected = 'rejected';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu penetapan',
            self::Established => 'Ditetapkan',
            self::Rejected => 'Ditolak',
            self::Completed => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Established => 'teal',
            self::Rejected => 'danger',
            self::Completed => 'success',
        };
    }
}
