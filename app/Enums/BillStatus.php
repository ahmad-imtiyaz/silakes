<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status tagihan.
 */
enum BillStatus: string
{
    use HasOptions;

    case Open = 'open';
    case Final = 'final';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Final => 'Final',
            self::PartiallyPaid => 'Dibayar sebagian',
            self::Paid => 'Lunas',
            self::Cancelled => 'Batal',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Open => 'gray',
            self::Final => 'info',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
            self::Cancelled => 'danger',
        };
    }
}
