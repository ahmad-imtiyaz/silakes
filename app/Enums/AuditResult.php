<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil satu butir kriteria pada satu sampel audit.
 */
enum AuditResult: string
{
    use HasOptions;

    case Conforming = 'conforming';
    case Nonconforming = 'nonconforming';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Conforming => 'Sesuai',
            self::Nonconforming => 'Tidak sesuai',
            self::NotApplicable => 'Tidak berlaku',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Conforming => 'success',
            self::Nonconforming => 'danger',
            self::NotApplicable => 'gray',
        };
    }
}
