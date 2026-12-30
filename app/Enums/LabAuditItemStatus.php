<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Penilaian butir audit kelayakan (Lampiran 1: Sesuai = bukti tersedia dan diterapkan; Belum = belum tersedia/tidak diterapkan; N/A = tidak relevan).
 */
enum LabAuditItemStatus: string
{
    use HasOptions;

    case Conforming = 'conforming';
    case Nonconforming = 'nonconforming';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Conforming => 'Sesuai',
            self::Nonconforming => 'Belum',
            self::NotApplicable => 'N/A',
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
