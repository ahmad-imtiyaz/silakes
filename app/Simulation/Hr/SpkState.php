<?php

namespace App\Simulation\Hr;

/**
 * Keadaan Surat Penugasan Klinis (SPK) seorang tenaga kesehatan untuk pengingat rekredensial
 * (rancangan 19 D): berakhir ≤ 90 hari kuning, sudah berakhir merah, sama seperti pengingat dokumen.
 */
enum SpkState: string
{
    case Valid = 'valid';
    case Expiring = 'expiring';
    case Expired = 'expired';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'SPK berlaku',
            self::Expiring => 'SPK segera berakhir',
            self::Expired => 'SPK berakhir',
            self::None => 'Belum dikredensial',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Expiring => 'warning',
            self::Expired => 'danger',
            self::None => 'gray',
        };
    }

    /** Perlu tindak lanjut (rekredensial atau kredensial awal). */
    public function needsAction(): bool
    {
        return $this !== self::Valid;
    }
}
