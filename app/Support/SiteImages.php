<?php

namespace App\Support;

use App\Models\SiteImage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Once;

/**
 * Pembaca slot gambar (AGENT.md §8.4). Urutannya: unggahan Kepala Lab (tabel site_images),
 * lalu gambar bawaan public/images/{slot}.jpg (foto kegiatan/ilustrasi raster tim) atau {slot}.png (logo
 * berlatar transparan), lalu ilustrasi SVG cadangan public/images/{slot}.svg.
 */
final class SiteImages
{
    public static function url(string $slot): string
    {
        $uploaded = self::uploaded()[$slot] ?? null;

        if ($uploaded !== null) {
            return route('site-image', ['file' => basename($uploaded['path'])]);
        }

        return asset('images/'.(self::defaultFile($slot) ?? "{$slot}.svg"));
    }

    /**
     * Apakah slot punya gambar unggahan Kepala Lab.
     */
    public static function has(string $slot): bool
    {
        return isset(self::uploaded()[$slot]);
    }

    /**
     * Apakah slot punya gambar apa pun (unggahan atau bawaan).
     */
    public static function available(string $slot): bool
    {
        return self::has($slot) || self::defaultFile($slot) !== null;
    }

    /**
     * Apakah gambar yang dipakai berupa foto/raster (bukan SVG berlatar transparan).
     */
    public static function isRaster(string $slot): bool
    {
        return self::has($slot) || preg_match('/\.(jpg|png)$/', self::defaultFile($slot) ?? '') === 1;
    }

    public static function alt(string $slot, string $fallback): string
    {
        return self::uploaded()[$slot]['alt'] ?? $fallback;
    }

    /**
     * Nama berkas bawaan yang ada untuk slot: {slot}.jpg lebih dulu, lalu {slot}.png, lalu {slot}.svg.
     */
    private static function defaultFile(string $slot): ?string
    {
        return once(function () use ($slot): ?string {
            foreach (['jpg', 'png', 'svg'] as $extension) {
                if (is_file(public_path("images/{$slot}.{$extension}"))) {
                    return "{$slot}.{$extension}";
                }
            }

            return null;
        });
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
