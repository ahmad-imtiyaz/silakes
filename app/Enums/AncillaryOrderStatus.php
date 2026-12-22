<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status permintaan penunjang.
 */
enum AncillaryOrderStatus: string
{
    use HasOptions;

    case Requested = 'requested';
    case Processing = 'processing';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Diminta',
            self::Processing => 'Diproses',
            self::Done => 'Selesai',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Processing => 'info',
            self::Done => 'success',
        };
    }
}
