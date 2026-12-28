<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis baris kartu stok. Masuk bernilai positif, keluar negatif.
 */
enum StockMovementType: string
{
    use HasOptions;

    case Opening = 'opening';
    case Receipt = 'receipt';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Usage = 'usage';
    case Adjustment = 'adjustment';
    case HoldOut = 'hold_out';
    case HoldIn = 'hold_in';
    case Return = 'return';
    case Disposal = 'disposal';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Saldo awal',
            self::Receipt => 'Penerimaan dari pemasok',
            self::TransferOut => 'Kirim ke unit',
            self::TransferIn => 'Terima dari gudang',
            self::Usage => 'Pemakaian',
            self::Adjustment => 'Koreksi opname',
            self::HoldOut => 'Ditahan ke karantina',
            self::HoldIn => 'Masuk karantina',
            self::Return => 'Retur ke pemasok',
            self::Disposal => 'Pemusnahan',
        };
    }
}
