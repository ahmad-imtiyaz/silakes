<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Keputusan akhir pelamar menurut peringkat nilai akhir (dibekukan saat hasil seleksi diajukan).
 */
enum ApplicantDecision: string
{
    use HasOptions;

    case Accepted = 'accepted';
    case Reserve = 'reserve';
    case NotAccepted = 'not_accepted';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Diterima',
            self::Reserve => 'Cadangan',
            self::NotAccepted => 'Tidak diterima',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Accepted => 'success',
            self::Reserve => 'warning',
            self::NotAccepted => 'gray',
        };
    }
}
