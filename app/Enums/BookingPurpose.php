<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tujuan booking ruang.
 */
enum BookingPurpose: string
{
    use HasOptions;

    case Practicum = 'practicum';
    case Research = 'research';
    case CommunityService = 'community_service';
    case Training = 'training';

    public function label(): string
    {
        return match ($this) {
            self::Practicum => 'Praktikum',
            self::Research => 'Penelitian',
            self::CommunityService => 'Pengabdian masyarakat',
            self::Training => 'Pelatihan',
        };
    }
}
