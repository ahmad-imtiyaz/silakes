<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis rencana kegiatan Puskesmas (U-06): Rencana Usulan Kegiatan dan Rencana Pelaksanaan Kegiatan.
 */
enum ActivityPlanType: string
{
    use HasOptions;

    case Ruk = 'ruk';
    case Rpk = 'rpk';

    public function label(): string
    {
        return match ($this) {
            self::Ruk => 'Rencana Usulan Kegiatan (RUK)',
            self::Rpk => 'Rencana Pelaksanaan Kegiatan (RPK)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Ruk => 'RUK',
            self::Rpk => 'RPK',
        };
    }

    /** Awalan nomor dokumen (RUK-0001, RPK-0001). */
    public function prefix(): string
    {
        return mb_strtoupper($this->value);
    }
}
