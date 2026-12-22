<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Cara pembayaran.
 */
enum PaymentMethod: string
{
    use HasOptions;

    case Cash = 'cash';
    case NonCash = 'non_cash';
    case Guarantor = 'guarantor';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::NonCash => 'Non-tunai',
            self::Guarantor => 'Dijamin penjamin',
        };
    }
}
