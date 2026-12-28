<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil satu percobaan ke penerima tiruan: berhasil diterima, atau gagal (ditolak beserta alasan).
 */
enum ExchangeStatus: string
{
    use HasOptions;

    case Success = 'success';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Berhasil',
            self::Failed => 'Gagal',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Failed => 'danger',
        };
    }
}
