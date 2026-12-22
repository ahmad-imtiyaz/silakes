<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Mode pengerjaan skenario.
 */
enum ScenarioMode: string
{
    use HasOptions;

    case Individual = 'individual';
    case Group = 'group';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individu',
            self::Group => 'Kelompok',
        };
    }
}
