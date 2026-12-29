<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil pelatihan per peserta.
 */
enum TrainingResult: string
{
    use HasOptions;

    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum dicatat',
            self::Passed => 'Lulus',
            self::Failed => 'Tidak lulus',
            self::Absent => 'Tidak hadir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Passed => 'success',
            self::Failed => 'danger',
            self::Absent => 'warning',
        };
    }
}
