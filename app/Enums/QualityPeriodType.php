<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Periode pengukuran indikator mutu (kolom "Periode" master): bulanan atau semesteran.
 */
enum QualityPeriodType: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Semester = 'semester';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Bulanan',
            self::Semester => 'Semesteran',
        };
    }

    public static function fromMasterText(string $text): ?self
    {
        return match (mb_strtolower(trim($text))) {
            'bulanan' => self::Monthly,
            'semesteran' => self::Semester,
            default => null,
        };
    }
}
