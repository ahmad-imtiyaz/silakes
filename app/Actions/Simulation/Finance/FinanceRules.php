<?php

namespace App\Actions\Simulation\Finance;

use App\Exceptions\BusinessRuleException;

/**
 * Aturan bersama action keuangan U-05B lanjutan: perapian teks isian dan alasan wajib.
 */
final class FinanceRules
{
    /** Teks isian yang dirapikan; kosong menjadi null. */
    public static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** Alasan wajib (penolakan, pengembalian): minimal 5 karakter. */
    public static function reason(?string $value, string $what): string
    {
        $value = self::text($value);

        if ($value === null || mb_strlen($value) < 5) {
            throw new BusinessRuleException("Tulis alasan {$what} (minimal 5 karakter).");
        }

        return $value;
    }

    /** Nilai rupiah dibulatkan ke 2 desimal. */
    public static function money(float|int|string|null $value): float
    {
        return round((float) $value, 2);
    }
}
