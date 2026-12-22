<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal paket data simulasi.
 */
enum DatasetSource: string
{
    use HasOptions;

    case Package = 'package';
    case Generated = 'generated';
    case Imported = 'imported';

    public function label(): string
    {
        return match ($this) {
            self::Package => 'Paket',
            self::Generated => 'Dibangkitkan',
            self::Imported => 'Impor',
        };
    }
}
