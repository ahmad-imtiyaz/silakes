<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kelompok penggajian pegawai (rancangan 20 bagian E): gaji (tetap & kontrak: gaji pokok + tunjangan + iuran),
 * honorarium (honorer: honor tetap tanpa tunjangan dan tanpa iuran), atau tidak digaji (dokter mitra).
 */
enum PayrollGroup: string
{
    use HasOptions;

    case Salary = 'salary';
    case Honorarium = 'honorarium';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Salary => 'Gaji',
            self::Honorarium => 'Honorarium',
            self::None => 'Tidak digaji',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Salary => 'info',
            self::Honorarium => 'teal',
            self::None => 'gray',
        };
    }
}
