<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Sisi saldo normal akun pada jurnal berpasangan (rancangan 20): aset & beban bertambah di debit,
 * kewajiban, ekuitas, dan pendapatan bertambah di kredit.
 */
enum BalanceSide: string
{
    use HasOptions;

    case Debit = 'debit';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Debit => 'Debit',
            self::Credit => 'Kredit',
        };
    }

    /** Saldo bertanda (debit − kredit) dibaca menurut saldo normal: positif = saldo normal. */
    public function present(float $signed): float
    {
        return round($this === self::Debit ? $signed : -$signed, 2);
    }
}
