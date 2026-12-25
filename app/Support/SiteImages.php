<?php

namespace App\Support;

use App\Models\SiteImage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Once;

/**
 * Pembaca slot gambar (AGENT.md §8.4): unggahan Kepala Lab di tabel site_images dipakai lebih dulu,
 * bila kosong pakai gambar bawaan public/images/{slot}.svg.
 */
final class SiteImages
{
    public static function url(string $slot): string
    {
        $uploaded = self::uploaded()[$slot] ?? null;

        return $uploaded !== null
            ? route('site-image', ['file' => basename($uploaded['path'])])
            : asset("images/{$slot}.svg");
    }

    public static function has(string $slot): bool
    {
        return isset(self::uploaded()[$slot]);
    }

    public static function alt(string $slot, string $fallback): string
    {
        return self::uploaded()[$slot]['alt'] ?? $fallback;
    }

    /**
     * Dipanggil setelah gambar diganti agar permintaan yang sama membaca data baru.
     */
    public static function forget(): void
    {
        Once::flush();
    }

    /**
     * @return array<string, array{path: string, alt: string}>
     */
    private static function uploaded(): array
    {
        return once(function (): array {
            try {
                return SiteImage::query()->get(['slot', 'path', 'alt_text'])
                    ->mapWithKeys(fn (SiteImage $image) => [$image->slot => ['path' => $image->path, 'alt' => $image->alt_text]])
                    ->all();
            } catch (QueryException) {
                return [];
            }
        });
    }
}
