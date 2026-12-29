<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal angka baris lembar biaya: diisi manual, pemakaian barang dari kartu stok (U-05C), atau
 * lembur disetujui yang diteruskan Bagian SDM (U-05A, rekap RLB-), atau penyusutan aset yang ditetapkan
 * (U-05C, PSY-; Tahap 3), atau gaji & tunjangan dari daftar gaji yang disetujui (DG-; Tahap 3).
 */
enum CostLineSource: string
{
    use HasOptions;

    case Manual = 'manual';
    case StockUsage = 'stock_usage';
    case Overtime = 'overtime';
    case Depreciation = 'depreciation';
    case Payroll = 'payroll';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Diisi manual',
            self::StockUsage => 'Pemakaian barang (U-05C)',
            self::Overtime => 'Lembur disetujui (U-05A)',
            self::Depreciation => 'Penyusutan aset (U-05C)',
            self::Payroll => 'Gaji & tunjangan (penggajian)',
        };
    }
}
