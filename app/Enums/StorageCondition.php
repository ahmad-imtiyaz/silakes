<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kondisi simpan barang dan titik pantau suhu U-05C (Tahap 3, rancangan 18 bagian D).
 */
enum StorageCondition: string
{
    use HasOptions;

    case Room = 'room';
    case Cold = 'cold';

    public function label(): string
    {
        return match ($this) {
            self::Room => 'Suhu ruang',
            self::Cold => 'Dingin 2–8 °C',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Room => 'gray',
            self::Cold => 'sky',
        };
    }

    /** Rentang bawaan untuk titik pantau baru (°C). */
    public function defaultRange(): array
    {
        return match ($this) {
            self::Room => [15.0, 25.0],
            self::Cold => [2.0, 8.0],
        };
    }
}
