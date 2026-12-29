<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil seleksi administrasi pelamar (diputuskan Bagian SDM).
 */
enum ApplicantAdminStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum diperiksa',
            self::Passed => 'Lolos administrasi',
            self::Failed => 'Tidak lolos administrasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Passed => 'success',
            self::Failed => 'danger',
        };
    }
}
