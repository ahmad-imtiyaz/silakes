<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tanggapan pegawai atas penilaian kinerjanya: setuju, atau keberatan (tanggapan wajib).
 */
enum EmployeeResponse: string
{
    use HasOptions;

    case Agree = 'agree';
    case Object = 'object';

    public function label(): string
    {
        return match ($this) {
            self::Agree => 'Setuju',
            self::Object => 'Keberatan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Agree => 'success',
            self::Object => 'warning',
        };
    }
}
