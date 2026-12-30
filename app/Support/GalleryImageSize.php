<?php

namespace App\Support;

use App\Models\GalleryItem;
use Illuminate\Support\Facades\Storage;

/**
 * Ukuran gambar kecil galeri (lebar, tinggi) untuk atribut width/height, agar kisi masonry tidak bergeser saat
 * gambar dimuat. Hanya membaca kepala berkas; disimpan selama satu permintaan.
 */
final class GalleryImageSize
{
    /** @var array<string, array{0: int, 1: int}|null> */
    private static array $cache = [];

    /**
     * @return array{0: int, 1: int}|null
     */
    public static function of(GalleryItem $item): ?array
    {
        $relative = $item->isVideo() ? $item->poster_path : ($item->thumb_path ?? $item->path);
        if ($relative === null) {
            return null;
        }

        $full = $item->source === GalleryItem::UPLOADED ? Storage::disk('local')->path($relative) : public_path($relative);

        return self::$cache[$full] ??= (is_file($full) && ($info = @getimagesize($full)) !== false ? [$info[0], $info[1]] : null);
    }
}
