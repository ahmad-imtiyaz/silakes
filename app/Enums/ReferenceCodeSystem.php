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

    /**
     * Jenis kode di RME: kode diagnosis atau kode tindakan.
     */
    public function codeKind(): CodeKind
    {
        return match ($this) {
            self::DiagnosisPractice => CodeKind::Diagnosis,
            self::ProcedurePractice => CodeKind::Procedure,
        };
    }
}
