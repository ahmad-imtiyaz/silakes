<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status survei kepuasan layanan lab.
 */
enum LabSurveyStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Open => 'Dibuka',
            self::Closed => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Open => 'success',
            self::Closed => 'info',
        };
    }
}
