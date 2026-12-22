<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis penjamin (semua tiruan).
 */
enum PayerType: string
{
    use HasOptions;

    case SelfPay = 'self_pay';
    case JknMock = 'jkn_mock';
    case Insurance = 'insurance';

    public function label(): string
    {
        return match ($this) {
            self::SelfPay => 'Umum',
            self::JknMock => 'JKN (tiruan)',
            self::Insurance => 'Asuransi (tiruan)',
        };
    }
}
