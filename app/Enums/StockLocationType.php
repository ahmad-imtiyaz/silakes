<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis lokasi stok U-05C: gudang, unit pemakai, atau area karantina (stok tertahan).
 */
enum StockLocationType: string
{
    use HasOptions;

    case Warehouse = 'warehouse';
    case Unit = 'unit';
    case Quarantine = 'quarantine';

    public function label(): string
    {
        return match ($this) {
            self::Warehouse => 'Gudang',
            self::Unit => 'Unit pemakai',
            self::Quarantine => 'Karantina',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Warehouse => 'info',
            self::Unit => 'teal',
            self::Quarantine => 'danger',
        };
    }
}
