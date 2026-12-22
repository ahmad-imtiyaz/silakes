<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis kode pada RME.
 */
enum CodeKind: string
{
    use HasOptions;

    case Diagnosis = 'diagnosis';
    case Procedure = 'procedure';

    public function label(): string
    {
        return match ($this) {
            self::Diagnosis => 'Diagnosis',
            self::Procedure => 'Tindakan',
        };
    }
}
