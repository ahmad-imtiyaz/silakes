<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status rencana tindak lanjut (RTL) U-06: direncanakan → berjalan → selesai. Status tetap bisa
 * diperbarui setelah lembar evaluasi final.
 */
enum FollowUpStatus: string
{
    use HasOptions;

    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::InProgress => 'Berjalan',
            self::Done => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::InProgress => 'info',
            self::Done => 'success',
        };
    }
}
