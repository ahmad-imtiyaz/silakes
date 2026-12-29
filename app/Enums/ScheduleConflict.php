<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Benturan pada satu penugasan jadwal dinas (aturan B-1 sampai B-4 rancangan 13, B-5 rancangan 19). Penugasan baru yang
 * berbenturan ditolak; benturan yang muncul kemudian ditandai dan penugasannya tidak dihitung sah.
 */
enum ScheduleConflict: string
{
    use HasOptions;

    case Overlap = 'B-1';
    case OnLeave = 'B-2';
    case Inactive = 'B-3';
    case Competency = 'B-4';
    case Credential = 'B-5';

    public function label(): string
    {
        return match ($this) {
            self::Overlap => 'B-1 Waktu bertumpuk',
            self::OnLeave => 'B-2 Sedang cuti',
            self::Inactive => 'B-3 Pegawai tidak aktif',
            self::Competency => 'B-4 Kompetensi/izin',
            self::Credential => 'B-5 Kredensial (SPK)',
        };
    }
}
