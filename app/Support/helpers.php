<?php

use App\Models\SiteImage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

if (! function_exists('site_image')) {
    /**
     * URL gambar untuk sebuah slot (AGENT.md §8.4). Gambar unggahan Kepala Lab (/admin/tampilan)
     * dipakai lebih dulu; bila kosong, pakai gambar bawaan public/images/{slot}.svg.
     */
    function site_image(string $slot): string
    {
        $uploaded = once(function (): array {
            try {
                return SiteImage::query()->pluck('path', 'slot')->all();
            } catch (QueryException) {
                return [];
            }
        });

        return isset($uploaded[$slot])
            ? Storage::disk('public')->url($uploaded[$slot])
            : asset("images/{$slot}.svg");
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
