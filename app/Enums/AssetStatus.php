<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status aset: di gudang (belum ditempatkan), dipakai di unit, atau dihapus.
 */
enum AssetStatus: string
{
    use HasOptions;

    case InStorage = 'in_storage';
    case InUse = 'in_use';
    case Disposed = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::InStorage => 'Di gudang',
            self::InUse => 'Dipakai',
            self::Disposed => 'Dihapus',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::InStorage => 'info',
            self::InUse => 'success',
            self::Disposed => 'gray',
        };
    }
}
