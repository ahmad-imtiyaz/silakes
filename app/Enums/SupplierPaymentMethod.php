<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Cara membayar tagihan pemasok (simulasi; tidak ada transfer sungguhan).
 */
enum SupplierPaymentMethod: string
{
    use HasOptions;

    case Transfer = 'transfer';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer bank (simulasi)',
            self::Cash => 'Tunai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Transfer => 'info',
            self::Cash => 'gray',
        };
    }
}
