<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status stok opname: dihitung petugas lokasi, koreksinya disetujui Pemberi Persetujuan.
 */
enum StockOpnameStatus: string
{
    use HasOptions;

    case Counting = 'counting';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Counting => 'Sedang dihitung',
            self::Submitted => 'Diajukan',
            self::Approved => 'Koreksi disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Counting => 'warning',
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }

    /** Opname yang belum selesai: satu lokasi hanya boleh punya satu. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Counting, self::Submitted], true);
    }
}
