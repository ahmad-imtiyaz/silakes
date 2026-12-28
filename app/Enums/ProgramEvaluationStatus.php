<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status lembar evaluasi program (U-06): draf → final. Angka per desa dibekukan saat final.
 */
enum ProgramEvaluationStatus: string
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
