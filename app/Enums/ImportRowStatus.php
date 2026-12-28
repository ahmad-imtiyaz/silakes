<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status satu baris impor. Dihitung ulang otomatis oleh ImportChecker setiap ada perubahan:
 * dibuang tetap dibuang; masih ada kesalahan → gagal; isi berbeda dari aslinya → dikoreksi;
 * sisanya → diterima.
 */
enum ImportRowStatus: string
{
    use HasOptions;

    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Corrected = 'corrected';
    case Excluded = 'excluded';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Diterima',
            self::Rejected => 'Gagal',
            self::Corrected => 'Dikoreksi',
            self::Excluded => 'Dibuang',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Corrected => 'info',
            self::Excluded => 'gray',
        };
    }

    /** Baris yang dipakai (ikut rekap dan ekspor data). */
    public function isUsable(): bool
    {
        return $this === self::Accepted || $this === self::Corrected;
    }

    /**
     * @return list<string>
     */
    public static function usableValues(): array
    {
        return [self::Accepted->value, self::Corrected->value];
    }
}
