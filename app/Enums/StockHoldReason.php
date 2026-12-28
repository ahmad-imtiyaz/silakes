<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Penyebab stok ditahan (dokumen Bu Arum: "Blokir pengeluaran stok rusak, kedaluwarsa, atau ditarik").
 */
enum StockHoldReason: string
{
    use HasOptions;

    case Damaged = 'damaged';
    case Expired = 'expired';
    case Recalled = 'recalled';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => 'Rusak',
            self::Expired => 'Kedaluwarsa',
            self::Recalled => 'Ditarik pemasok',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Damaged => 'warning',
            self::Expired => 'danger',
            self::Recalled => 'sky',
        };
    }
}
