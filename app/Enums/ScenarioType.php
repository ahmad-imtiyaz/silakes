<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis skenario.
 */
enum ScenarioType: string
{
    use HasOptions;

    case Practicum = 'practicum';
    case Exam = 'exam';

    public function label(): string
    {
        return match ($this) {
            self::Practicum => 'Praktikum',
            self::Exam => 'Ujian',
        };
    }
}
