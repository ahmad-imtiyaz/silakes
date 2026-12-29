<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Arah penyimpangan suhu terhadap batas titik pantau.
 */
enum ExcursionDirection: string
{
    use HasOptions;

    case High = 'high';
    case Low = 'low';

    public function label(): string
    {
        return match ($this) {
            self::High => 'Di atas batas atas',
            self::Low => 'Di bawah batas bawah',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::High => 'danger',
            self::Low => 'sky',
        };
    }
}
