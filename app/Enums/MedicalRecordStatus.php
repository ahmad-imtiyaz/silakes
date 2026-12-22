<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status RME.
 */
enum MedicalRecordStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Verified = 'verified';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Verified => 'Terverifikasi',
            self::Final => 'Final',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Verified => 'info',
            self::Final => 'success',
        };
    }
}
