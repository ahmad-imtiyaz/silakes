<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status RTL mutu lab (Bab 9.2 butir 4: tindakan korektif, PIC, tenggat, bukti penyelesaian).
 */
enum LabActionStatus: string
{
    use HasOptions;

    case Open = 'open';
    case AwaitingVerification = 'awaiting_verification';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::AwaitingVerification => 'Menunggu verifikasi',
            self::Done => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::AwaitingVerification => 'info',
            self::Done => 'success',
        };
    }
}
