<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis akun U-05B. Akun hanya mengelompokkan angka (bukan jurnal berpasangan; itu Pengembangan).
 * Tahap 3: aset tetap (harga perolehan & akumulasi penyusutan aset U-05C).
 */
enum AccountType: string
{
    use HasOptions;

    case Cash = 'cash';
    case Receivable = 'receivable';
    case FixedAsset = 'fixed_asset';
    case Payable = 'payable';
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Kas & bank',
            self::Receivable => 'Piutang',
            self::FixedAsset => 'Aset tetap',
            self::Payable => 'Utang',
            self::Revenue => 'Pendapatan',
            self::Expense => 'Belanja / beban',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Cash => 'info',
            self::Receivable => 'warning',
            self::FixedAsset => 'sky',
            self::Payable => 'danger',
            self::Revenue => 'success',
            self::Expense => 'gray',
        };
    }
}
