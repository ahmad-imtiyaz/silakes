<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis rencana pengadaan U-05C: rencana kebutuhan bulanan (Tahap 2) atau usulan pemesanan ulang
 * dari titik pesan ulang (Tahap 3, rancangan 18). Keduanya memakai alur yang sama:
 * disusun Petugas Pengadaan → disetujui Pemberi Persetujuan → menjadi pesanan.
 */
enum ProcurementPlanKind: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Reorder = 'reorder';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Rencana kebutuhan',
            self::Reorder => 'Usulan pemesanan ulang',
        };
    }

    /** Awalan nomor dokumen. */
    public function prefix(): string
    {
        return match ($this) {
            self::Monthly => 'RKB',
            self::Reorder => 'RPU',
        };
    }
}
