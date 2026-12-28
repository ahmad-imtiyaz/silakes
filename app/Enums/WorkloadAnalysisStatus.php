<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status lembar analisis beban kerja (ABK-): draf masih bisa diubah, final dibekukan beserta tenaga tersedia.
 */
enum WorkloadAnalysisStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Final => 'Final',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Final => 'success',
        };
    }
}
