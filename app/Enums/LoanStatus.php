<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status peminjaman alat: diajukan → disetujui (siap diambil) → dipinjam → dikembalikan.
 */
enum LoanStatus: string
{
    use HasOptions;

    case Requested = 'requested';
    case Approved = 'approved';
    case Borrowed = 'borrowed';
    case Returned = 'returned';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu persetujuan',
            self::Approved => 'Siap diambil',
            self::Borrowed => 'Dipinjam',
            self::Returned => 'Dikembalikan',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Approved => 'sky',
            self::Borrowed => 'info',
            self::Returned => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }

    /**
     * Peminjaman yang memakai stok alat (sudah disetujui atau sedang dibawa).
     *
     * @return list<self>
     */
    public static function holding(): array
    {
        return [self::Approved, self::Borrowed];
    }

    /**
     * Peminjaman yang masih berjalan (belum selesai).
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Requested, self::Approved, self::Borrowed];
    }
}
