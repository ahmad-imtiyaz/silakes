<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status permintaan barang unit ke gudang sampai serah terima.
 */
enum StockTransferStatus: string
{
    use HasOptions;

    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case InTransit = 'in_transit';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::InTransit => 'Dalam perjalanan',
            self::Received => 'Diterima',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Approved => 'sky',
            self::Rejected => 'danger',
            self::InTransit => 'warning',
            self::Received => 'success',
            self::Cancelled => 'gray',
        };
    }
}
