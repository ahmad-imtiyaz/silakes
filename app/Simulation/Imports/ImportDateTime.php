<?php

namespace App\Simulation\Imports;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Membaca tanggal + jam di berkas impor secara ketat (tanggal yang tidak ada, mis. 30/02, ditolak).
 *
 * Format yang diterima: HH/BB/TTTT JJ:MM (05/01/2027 08:40) dan TTTT-BB-HH JJ:MM (2027-01-05 08:40),
 * detik boleh ada, jam boleh dipisah titik (08.40). Sel tanggal Excel diubah ke format pertama
 * saat berkas dibaca (ImportFileReader).
 */
final class ImportDateTime
{
    public const FORMAT = 'd/m/Y H:i';

    public static function parse(string $value): ?CarbonImmutable
    {
        $value = trim((string) preg_replace('/\s+/', ' ', $value));

        if (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4}) (\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?$~', $value, $m) === 1) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})[ T](\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?$~', $value, $m) === 1) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        [$hour, $minute, $second] = [(int) $m[4], (int) $m[5], (int) ($m[6] ?? 0)];

        if (! checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day, $hour, $minute, $second, config('app.timezone'));
    }

    public static function format(CarbonInterface $moment): string
    {
        return $moment->format(self::FORMAT);
    }
}
