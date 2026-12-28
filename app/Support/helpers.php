<?php

use App\Support\SiteImages;

if (! function_exists('site_image')) {
    /**
     * URL gambar untuk sebuah slot (AGENT.md §8.4). Gambar unggahan Kepala Lab (/admin/tampilan)
     * dipakai lebih dulu; bila kosong, pakai gambar bawaan public/images/{slot}.svg.
     */
    function site_image(string $slot): string
    {
        return SiteImages::url($slot);
    }
}

if (! function_exists('rupiah')) {
    /**
     * Format mata uang AGENT.md §2.7: Rp1.234.567 (negatif: -Rp1.234.567, mis. baris koreksi).
     */
    function rupiah(float|int|string|null $amount): string
    {
        $value = round((float) $amount);

        return ($value < 0 ? '-' : '').'Rp'.number_format(abs($value), 0, ',', '.');
    }
}

if (! function_exists('angka')) {
    /**
     * Format angka Indonesia: 79.200 · 1,25 · 0,2. Dengan $trim, nol di belakang koma dibuang
     * (4,00 → 4); tanpa $trim jumlah desimal tetap (5,00).
     */
    function angka(float|int|string|null $value, int $decimals = 2, bool $trim = true): string
    {
        $formatted = number_format((float) $value, $decimals, ',', '.');

        if ($trim && $decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted === '-0' ? '0' : $formatted;
    }
}
