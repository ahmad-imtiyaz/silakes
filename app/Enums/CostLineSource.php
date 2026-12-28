<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal angka baris lembar biaya. "Lembur disetujui (U-05A)" disiapkan untuk aliran U-05A → U-05B;
 * tombol tariknya dibuat bersama modul SDM.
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
