<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status pengumpulan.
 */
enum SubmissionStatus: string
{
    use HasOptions;

    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Dikerjakan',
            self::Submitted => 'Dikumpulkan',
            self::Graded => 'Dinilai',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::InProgress => 'warning',
            self::Submitted => 'info',
            self::Graded => 'success',
        };
    }
}
