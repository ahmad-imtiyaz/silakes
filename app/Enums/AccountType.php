<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis akun U-05B. Akun hanya mengelompokkan angka (bukan jurnal berpasangan; itu Pengembangan).
 */
enum AccountType: string
{
    use HasOptions;

    case Cash = 'cash';
    case Receivable = 'receivable';
    case Payable = 'payable';
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Kas & bank',
            self::Receivable => 'Piutang',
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
            self::Payable => 'danger',
            self::Revenue => 'success',
            self::Expense => 'gray',
        };
    }
}
