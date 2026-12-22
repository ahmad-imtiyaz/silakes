<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis akses RME.
 */
enum RecordAccessAction: string
{
    use HasOptions;

    case View = 'view';
    case Edit = 'edit';
    case Print = 'print';
    case Export = 'export';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Lihat',
            self::Edit => 'Ubah',
            self::Print => 'Cetak',
            self::Export => 'Ekspor',
        };
    }
}
