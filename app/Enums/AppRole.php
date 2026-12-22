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

    /**
     * Halaman beranda tiap peran.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::KepalaLab => 'admin.home',
            self::Dosen => 'lecturer.home',
            self::Mahasiswa => 'student.home',
            self::Laboran => 'lab.home',
        };
    }

    /**
     * Urutan bawaan bila pengguna punya lebih dari satu peran.
     *
     * @return list<self>
     */
    public static function priority(): array
    {
        return [self::KepalaLab, self::Dosen, self::Laboran, self::Mahasiswa];
    }
}
