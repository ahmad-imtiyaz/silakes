<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal kebutuhan pelatihan seorang peserta: P-1 kompetensi wajib jadwal, P-2 rencana pengembangan
 * dari penilaian kinerja, atau di luar daftar kebutuhan (wajib beralasan).
 */
enum TrainingNeedSource: string
{
    use HasOptions;

    case Competency = 'competency';
    case Development = 'development';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Competency => 'P-1 Kompetensi wajib jadwal',
            self::Development => 'P-2 Rencana pengembangan',
            self::Other => 'Di luar daftar kebutuhan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Competency => 'warning',
            self::Development => 'info',
            self::Other => 'gray',
        };
    }
}
