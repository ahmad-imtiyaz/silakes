<?php

namespace App\Enums;

use App\Practicum\SessionMonitor;

/**
 * Status kerja satu ruang simulasi di halaman Pantau Sesi (dihitung, tidak disimpan).
 */
enum GroupProgressStatus: string
{
    case NotStarted = 'not_started';
    case Working = 'working';
    case Idle = 'idle';
    case Submitted = 'submitted';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum mulai',
            self::Working => 'Sedang bekerja',
            self::Idle => 'Diam '.SessionMonitor::IDLE_MINUTES.'+ menit',
            self::Submitted => 'Sudah mengumpulkan',
            self::Graded => 'Dinilai',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::NotStarted => 'gray',
            self::Working => 'success',
            self::Idle => 'warning',
            self::Submitted => 'info',
            self::Graded => 'success',
        };
    }
}
