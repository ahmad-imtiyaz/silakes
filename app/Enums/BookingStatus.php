<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status booking ruang.
 */
enum BookingStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Status yang menahan ruang: menunggu keputusan atau sudah disetujui.
     *
     * @return list<string>
     */
    public static function active(): array
    {
        return [self::Pending->value, self::Approved->value];
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }
}
