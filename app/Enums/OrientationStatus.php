<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status program orientasi pegawai baru (ORT-).
 */
enum OrientationStatus: string
{
    use HasOptions;

    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Berjalan',
            self::Completed => 'Selesai, layak bekerja mandiri',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::InProgress => 'info',
            self::Completed => 'success',
        };
    }
}
