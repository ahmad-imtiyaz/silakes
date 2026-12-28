<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis kesalahan baris impor. Lima yang pertama disebut langsung di dokumen Bu Arum
 * ("data kosong, pengenal ganda, kode salah, urutan tanggal keliru, dan relasi yang putus");
 * format salah dan di luar periode turunan dari "format tanggal" dan "periode laporan".
 */
enum ImportErrorKind: string
{
    use HasOptions;

    case Empty = 'empty';
    case Duplicate = 'duplicate';
    case InvalidCode = 'invalid_code';
    case DateOrder = 'date_order';
    case BrokenRelation = 'broken_relation';
    case InvalidFormat = 'invalid_format';
    case OutOfPeriod = 'out_of_period';

    public function label(): string
    {
        return match ($this) {
            self::Empty => 'Data kosong',
            self::Duplicate => 'Pengenal ganda',
            self::InvalidCode => 'Kode salah',
            self::DateOrder => 'Urutan tanggal keliru',
            self::BrokenRelation => 'Relasi putus',
            self::InvalidFormat => 'Format salah',
            self::OutOfPeriod => 'Di luar periode',
        };
    }
}
