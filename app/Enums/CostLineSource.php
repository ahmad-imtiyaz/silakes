<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal angka baris lembar biaya: diisi manual, pemakaian barang dari kartu stok (U-05C), atau
 * lembur disetujui yang diteruskan Bagian SDM (U-05A, rekap RLB-).
 */
enum CostLineSource: string
{
    use HasOptions;

    case Manual = 'manual';
    case StockUsage = 'stock_usage';
    case Overtime = 'overtime';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Diisi manual',
            self::StockUsage => 'Pemakaian barang (U-05C)',
            self::Overtime => 'Lembur disetujui (U-05A)',
        };
    }
}
