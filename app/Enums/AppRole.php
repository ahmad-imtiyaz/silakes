<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Peran aplikasi (spatie/laravel-permission).
 */
enum AppRole: string
{
    use HasOptions;

    case KepalaLab = 'kepala_lab';
    case Dosen = 'dosen';
    case Mahasiswa = 'mahasiswa';
    case Laboran = 'laboran';

    public function label(): string
    {
        return match ($this) {
            self::KepalaLab => 'Kepala Lab',
            self::Dosen => 'Dosen',
            self::Mahasiswa => 'Mahasiswa',
            self::Laboran => 'Laboran',
        };
    }
}
