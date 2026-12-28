<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status penugasan jadwal dinas U-05A. "Perlu pengganti" muncul otomatis saat cuti pegawai disetujui;
 * penugasan yang sudah diisi pengganti tetap tercatat sebagai "digantikan".
 */
enum ShiftStatus: string
{
    use HasOptions;

    case Assigned = 'assigned';
    case NeedsReplacement = 'needs_replacement';
    case Replaced = 'replaced';

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Bertugas',
            self::NeedsReplacement => 'Perlu pengganti',
            self::Replaced => 'Digantikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Assigned => 'success',
            self::NeedsReplacement => 'warning',
            self::Replaced => 'gray',
        };
    }
}
