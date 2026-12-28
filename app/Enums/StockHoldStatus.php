<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status stok tertahan di karantina sampai tindak lanjutnya (retur ke pemasok atau pemusnahan).
 */
enum StockHoldStatus: string
{
    use HasOptions;

    case Held = 'held';
    case DisposalRequested = 'disposal_requested';
    case Returned = 'returned';
    case Disposed = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::Held => 'Tertahan',
            self::DisposalRequested => 'Pemusnahan diajukan',
            self::Returned => 'Diretur ke pemasok',
            self::Disposed => 'Dimusnahkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Held => 'danger',
            self::DisposalRequested => 'warning',
            self::Returned => 'success',
            self::Disposed => 'gray',
        };
    }

    /** Masih di karantina (belum ada tindak lanjut yang selesai). */
    public function isPending(): bool
    {
        return in_array($this, [self::Held, self::DisposalRequested], true);
    }
}
