<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis hubungan kerja pegawai fiktif (U-05A). Selain pegawai tetap, wajib punya dokumen kontrak kerja.
 */
enum EmploymentType: string
{
    use HasOptions;

    case Permanent = 'permanent';
    case Contract = 'contract';
    case Honorary = 'honorary';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'Tetap',
            self::Contract => 'Kontrak',
            self::Honorary => 'Honorer',
            self::Partner => 'Mitra',
        };
    }

    /** Pegawai yang wajib punya dokumen kontrak kerja yang berlaku. */
    public function requiresContract(): bool
    {
        return $this !== self::Permanent;
    }
}
