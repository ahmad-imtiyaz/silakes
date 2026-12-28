<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis baris lembar biaya: biaya langsung atau biaya bersama yang dialokasikan dengan dasar alokasi.
 */
enum CostLineKind: string
{
    use HasOptions;

    case Direct = 'direct';
    case Shared = 'shared';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Biaya langsung',
            self::Shared => 'Biaya bersama',
        };
    }
}
