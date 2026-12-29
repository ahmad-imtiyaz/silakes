<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status daftar gaji DG-: draf (bisa dihitung ulang) → diajukan (angka beku) → disetujui atau dikembalikan
 * Pemberi Persetujuan → dibayar (BKK-). Draf/dikembalikan bisa dibatalkan.
 */
enum PayrollStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Returned = 'returned';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu persetujuan',
            self::Approved => 'Disetujui',
            self::Returned => 'Dikembalikan',
            self::Paid => 'Dibayar',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'warning',
            self::Approved => 'info',
            self::Returned => 'danger',
            self::Paid => 'success',
            self::Cancelled => 'gray',
        };
    }
}
