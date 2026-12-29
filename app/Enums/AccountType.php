<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis akun U-05B. Tahap 2: mengelompokkan angka pendapatan, belanja, kas, piutang, dan utang.
 * Tahap 3: aset tetap (harga perolehan & akumulasi penyusutan aset U-05C) dan ekuitas untuk jurnal
 * berpasangan (rancangan 20). Saldo normal bawaan mengikuti jenis; akun lawan (mis. akumulasi
 * penyusutan) menimpanya lewat kolom sim_accounts.normal_balance.
 */
enum AccountType: string
{
    use HasOptions;

    case Cash = 'cash';
    case Receivable = 'receivable';
    case FixedAsset = 'fixed_asset';
    case Payable = 'payable';
    case Equity = 'equity';
    case Revenue = 'revenue';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Kas & bank',
            self::Receivable => 'Piutang',
            self::FixedAsset => 'Aset tetap',
            self::Payable => 'Utang',
            self::Equity => 'Ekuitas',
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
            self::Equity => 'teal',
            self::Revenue => 'success',
            self::Expense => 'gray',
        };
    }

    public function normalBalance(): BalanceSide
    {
        return match ($this) {
            self::Cash, self::Receivable, self::FixedAsset, self::Expense => BalanceSide::Debit,
            self::Payable, self::Equity, self::Revenue => BalanceSide::Credit,
        };
    }

    /** Akun neraca (aset, kewajiban, ekuitas); pendapatan & beban masuk laporan laba rugi. */
    public function isBalanceSheet(): bool
    {
        return ! in_array($this, [self::Revenue, self::Expense], true);
    }
}
