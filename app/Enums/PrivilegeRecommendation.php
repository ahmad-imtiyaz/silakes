<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Rekomendasi Kepala Unit untuk satu butir kewenangan (teks fiktif dari paket).
 */
enum PrivilegeRecommendation: string
{
    use HasOptions;

    case Independent = 'independent';
    case Supervised = 'supervised';
    case NotGranted = 'not_granted';

    public function label(): string
    {
        return match ($this) {
            self::Independent => 'Mandiri',
            self::Supervised => 'Dengan supervisi',
            self::NotGranted => 'Tidak diberikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Independent => 'success',
            self::Supervised => 'warning',
            self::NotGranted => 'gray',
        };
    }
}
