<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Sistem kode referensi latihan.
 */
enum ReferenceCodeSystem: string
{
    use HasOptions;

    case DiagnosisPractice = 'diagnosis_practice';
    case ProcedurePractice = 'procedure_practice';

    public function label(): string
    {
        return match ($this) {
            self::DiagnosisPractice => 'Diagnosis (latihan)',
            self::ProcedurePractice => 'Tindakan (latihan)',
        };
    }
}
