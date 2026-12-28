<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status pemenuhan pesanan ke pemasok (dokumen Bu Arum: "status pemenuhan").
 */
enum PurchaseOrderStatus: string
{
    use HasOptions;

    case Ordered = 'ordered';
    case Partial = 'partial';
    case Completed = 'completed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Ordered => 'Dipesan',
            self::Partial => 'Diterima sebagian',
            self::Completed => 'Selesai',
            self::Closed => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Ordered => 'info',
            self::Partial => 'warning',
            self::Completed => 'success',
            self::Closed => 'gray',
        };
    }

    /** Pesanan yang masih bisa diterima barangnya. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Ordered, self::Partial], true);
    }
}
