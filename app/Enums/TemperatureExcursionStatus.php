<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status penyimpangan suhu: terbuka → ditangani Petugas Gudang Farmasi → diverifikasi Pemberi Persetujuan.
 */
enum TemperatureExcursionStatus: string
{
    use HasOptions;

    case Open = 'open';
    case Handled = 'handled';
    case Verified = 'verified';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Handled => 'Menunggu verifikasi',
            self::Verified => 'Terverifikasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Handled => 'info',
            self::Verified => 'success',
        };
    }
}
