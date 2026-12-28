<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil uji pemulihan pada ruang uji.
 */
enum RestoreTestStatus: string
{
    use HasOptions;

    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Lulus uji',
            self::Failed => 'Gagal uji',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Passed => 'success',
            self::Failed => 'danger',
        };
    }
}
