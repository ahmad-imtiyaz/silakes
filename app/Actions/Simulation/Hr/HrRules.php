<?php

namespace App\Actions\Simulation\Hr;

use App\Exceptions\BusinessRuleException;
use Carbon\CarbonImmutable;

/**
 * Aturan bersama action SDM U-05A: perapian teks, alasan wajib, daftar isian, dan tanggal.
 */
final class HrRules
{
    /** Teks isian yang dirapikan; kosong menjadi null. */
    public static function text(mixed $value, int $max = 0): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return $max > 0 ? mb_substr($value, 0, $max) : $value;
    }

    /** Isian kosong (null atau hanya spasi). */
    public static function isBlank(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '';
    }

    /** Alasan wajib (penolakan): minimal 5 karakter. */
    public static function reason(mixed $value, string $what): string
    {
        $value = self::text($value);

        if ($value === null || mb_strlen($value) < 5) {
            throw new BusinessRuleException("Tulis alasan {$what} (minimal 5 karakter).");
        }

        return $value;
    }

    /**
     * Daftar butir teks (tugas, tanggung jawab, ...): butir kosong dibuang, paling sedikit satu.
     *
     * @return list<string>
     */
    public static function items(mixed $value, string $label, int $max = 20): array
    {
        $raw = is_array($value) ? $value : preg_split('/\R/', (string) $value);
        $items = [];

        foreach ((array) $raw as $item) {
            $item = self::text(ltrim((string) $item, "-•* \t"), 500);
            if ($item !== null) {
                $items[] = $item;
            }
        }

        if ($items === []) {
            throw new BusinessRuleException("Isi bagian {$label} paling sedikit satu butir.");
        }

        if (count($items) > $max) {
            throw new BusinessRuleException("Bagian {$label} paling banyak {$max} butir.");
        }

        return $items;
    }

    /** Tanggal isian (Y-m-d) yang wajib diisi. */
    public static function date(mixed $value, string $label): CarbonImmutable
    {
        $value = trim((string) $value);

        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', $value) : null;

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== $value) {
            throw new BusinessRuleException("Isi {$label} dengan tanggal yang benar.");
        }

        return $date;
    }

    /** Angka isian dalam batas; kosong/bukan angka ditolak. */
    public static function number(mixed $value, string $label, float $min, float $max): float
    {
        if (! is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            $minText = rtrim(rtrim(number_format($min, 2, ',', '.'), '0'), ',');
            $maxText = rtrim(rtrim(number_format($max, 2, ',', '.'), '0'), ',');

            throw new BusinessRuleException("{$label} harus berupa angka {$minText} sampai {$maxText}.");
        }

        return (float) $value;
    }
}
