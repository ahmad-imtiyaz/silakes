<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis baris lembar ABK: kegiatan pokok (volume × norma waktu) atau tugas penunjang (unsur penunjang).
 */
enum WorkloadActivityKind: string
{
    use HasOptions;

    case Main = 'main';
    case Support = 'support';

    public function label(): string
    {
        return match ($this) {
            self::Main => 'Kegiatan pokok',
            self::Support => 'Tugas penunjang',
        };
    }
}
