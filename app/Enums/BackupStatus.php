<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BackupStatus: string
{
    use HasOptions;

    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Selesai',
            self::Failed => 'Gagal dibuat',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }
}
