<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis isi galeri kegiatan: foto atau video pendek (diputar tanpa suara).
 */
enum GalleryKind: string
{
    use HasOptions;

    case Photo = 'photo';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Photo => 'Foto',
            self::Video => 'Video',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Photo => 'info',
            self::Video => 'warning',
        };
    }
}
