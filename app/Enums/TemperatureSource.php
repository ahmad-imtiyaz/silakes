<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal bacaan suhu: sensor tiruan (respons palsu yang selalu sama) atau dicatat manual oleh petugas.
 */
enum TemperatureSource: string
{
    use HasOptions;

    case Sensor = 'sensor';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Sensor => 'Sensor',
            self::Manual => 'Manual',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sensor => 'info',
            self::Manual => 'gray',
        };
    }
}
