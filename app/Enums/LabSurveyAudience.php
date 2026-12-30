<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Sasaran survei kepuasan layanan lab.
 */
enum LabSurveyAudience: string
{
    use HasOptions;

    case Students = 'students';
    case Lecturers = 'lecturers';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Students => 'Mahasiswa',
            self::Lecturers => 'Dosen',
            self::Both => 'Mahasiswa dan dosen',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Students => 'info',
            self::Lecturers => 'teal',
            self::Both => 'sky',
        };
    }
}
