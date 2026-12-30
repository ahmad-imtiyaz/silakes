<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status laporan insiden: dilaporkan → telaah (investigasi sederhana / RCA) → selesai.
 */
enum IncidentStatus: string
{
    use HasOptions;

    case Reported = 'reported';
    case Investigating = 'investigating';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Reported => 'Dilaporkan',
            self::Investigating => 'Dalam investigasi',
            self::Closed => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Reported => 'warning',
            self::Investigating => 'info',
            self::Closed => 'success',
        };
    }
}
