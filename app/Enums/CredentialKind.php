<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis berkas kredensial (KRD-): kredensial awal untuk tenaga yang belum punya SPK, rekredensial untuk
 * memperbarui SPK yang segera berakhir atau sudah berakhir.
 */
enum CredentialKind: string
{
    use HasOptions;

    case Initial = 'initial';
    case Recredential = 'recredential';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Kredensial awal',
            self::Recredential => 'Rekredensial',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Initial => 'info',
            self::Recredential => 'teal',
        };
    }
}
