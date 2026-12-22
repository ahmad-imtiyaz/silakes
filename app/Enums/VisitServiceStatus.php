<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status layanan pada kunjungan.
 */
enum VisitServiceStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum',
            self::Done => 'Selesai',
            self::Cancelled => 'Batal',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Done => 'success',
            self::Cancelled => 'danger',
        };
    }
}
