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

    /** Jam isian (HH:MM) yang wajib diisi, dikembalikan dalam menit sejak tengah malam. */
    public static function time(mixed $value, string $label): int
    {
        $value = trim((string) $value);

        if (preg_match('/^([01]\d|2[0-3])[:.]([0-5]\d)(:00)?$/', $value, $match) !== 1) {
            throw new BusinessRuleException("Isi {$label} dengan jam yang benar (JJ:MM).");
        }

        return (int) $match[1] * 60 + (int) $match[2];
    }

    /** Menit sejak tengah malam → "HH:MM:00" untuk kolom jam. */
    public static function timeString(int $minutes): string
    {
        return sprintf('%02d:%02d:00', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    /** Tanggal + jam isian (Y-m-d H:i, atau dari isian datetime-local Y-m-d\TH:i). Kosong = null bila boleh kosong. */
    public static function dateTime(mixed $value, string $label, bool $required = true): ?CarbonImmutable
    {
        $value = str_replace('T', ' ', trim((string) $value));

        if ($value === '') {
            if ($required) {
                throw new BusinessRuleException("Isi {$label}.");
            }

            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value) === 1) {
            $value = substr($value, 0, 16); // detik diabaikan
        }

        $date = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $value) : null;

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d H:i') !== $value) {
            throw new BusinessRuleException("Isi {$label} dengan tanggal dan jam yang benar.");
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

    /** Bilangan bulat dalam rentang (mis. jumlah tenaga, tahun pengalaman). */
    public static function wholeNumber(mixed $value, string $label, int $min, int $max): int
    {
        $number = self::number($value, $label, $min, $max);

        if (floor($number) !== $number) {
            throw new BusinessRuleException("{$label} harus bilangan bulat.");
        }

        return (int) $number;
    }
}
