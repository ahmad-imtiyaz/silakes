<?php

namespace App\Simulation\Hr;

/**
 * Keadaan satu dokumen pegawai untuk pengingat (dokumen Bu Arum: "Beri pengingat untuk dokumen
 * yang memiliki tanggal akhir"). Dokumen yang sudah diganti dokumen baru tidak diingatkan lagi.
 */
enum DocumentState: string
{
    case NoEndDate = 'no_end_date';
    case Valid = 'valid';
    case Expiring = 'expiring';
    case Expired = 'expired';
    case Superseded = 'superseded';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::NoEndDate => 'Tanpa tanggal akhir',
            self::Valid => 'Berlaku',
            self::Expiring => 'Segera berakhir',
            self::Expired => 'Kedaluwarsa',
            self::Superseded => 'Diganti dokumen baru',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NoEndDate, self::Valid => 'success',
            self::Expiring => 'warning',
            self::Expired, self::Rejected => 'danger',
            self::Superseded => 'gray',
        };
    }

    /** Perlu tindak lanjut (masuk daftar pengingat). */
    public function needsAction(): bool
    {
        return $this === self::Expiring || $this === self::Expired;
    }
}
