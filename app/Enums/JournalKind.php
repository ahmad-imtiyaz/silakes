<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis jurnal U-05B pengembangan (rancangan 20 bagian B): saldo awal dari paket (`SA-`), usulan otomatis
 * dari dokumen sumber, jurnal umum manual (penyesuaian), dan jurnal balik (koreksi jurnal terposting).
 */
enum JournalKind: string
{
    use HasOptions;

    case Opening = 'opening';
    case Auto = 'auto';
    case General = 'general';
    case Reversal = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Saldo awal',
            self::Auto => 'Dari dokumen sumber',
            self::General => 'Jurnal umum',
            self::Reversal => 'Jurnal balik',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Opening => 'teal',
            self::Auto => 'info',
            self::General => 'sky',
            self::Reversal => 'warning',
        };
    }

    /** Jurnal umum dan jurnal balik melewati persetujuan Pemberi Persetujuan. */
    public function needsApproval(): bool
    {
        return in_array($this, [self::General, self::Reversal], true);
    }
}
