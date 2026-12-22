<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status tiket antrean.
 */
enum QueueStatus: string
{
    use HasOptions;

    case Waiting = 'waiting';
    case Called = 'called';
    case Skipped = 'skipped';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Menunggu',
            self::Called => 'Dipanggil',
            self::Skipped => 'Dilewati',
            self::Done => 'Selesai',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'warning',
            self::Called => 'info',
            self::Skipped => 'gray',
            self::Done => 'success',
        };
    }
}
