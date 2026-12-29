<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenjang pendidikan pelamar dan syarat pendidikan minimal permintaan tenaga.
 * Urutan: SMA < D3 < D4 = S1 < S2 (D4 setara S1 untuk syarat minimal).
 */
enum EducationLevel: string
{
    use HasOptions;

    case HighSchool = 'sma';
    case Diploma3 = 'd3';
    case Diploma4 = 'd4';
    case Bachelor = 's1';
    case Master = 's2';

    public function label(): string
    {
        return match ($this) {
            self::HighSchool => 'SMA/SMK',
            self::Diploma3 => 'D3',
            self::Diploma4 => 'D4',
            self::Bachelor => 'S1',
            self::Master => 'S2',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::HighSchool => 1,
            self::Diploma3 => 2,
            self::Diploma4, self::Bachelor => 3,
            self::Master => 4,
        };
    }

    public function meets(self $minimum): bool
    {
        return $this->rank() >= $minimum->rank();
    }
}
