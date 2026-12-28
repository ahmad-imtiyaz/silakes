<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status tagihan pemasok U-05B: dicatat → diajukan → disetujui dibayar → lunas, atau dikembalikan ke pemasok.
 */
enum SupplierInvoiceStatus: string
{
    use HasOptions;

    case Recorded = 'recorded';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Returned = 'returned';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Recorded => 'Dicatat',
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui dibayar',
            self::Returned => 'Dikembalikan ke pemasok',
            self::Paid => 'Lunas',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Recorded => 'gray',
            self::Submitted => 'info',
            self::Approved => 'warning',
            self::Returned => 'danger',
            self::Paid => 'success',
        };
    }
}
