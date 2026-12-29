<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Keputusan petugas untuk satu bets terdampak penyimpangan suhu (aplikasi tidak memutuskan kelayakan barang).
 */
enum ExcursionBatchDecision: string
{
    use HasOptions;

    case Hold = 'hold';
    case Keep = 'keep';

    public function label(): string
    {
        return match ($this) {
            self::Hold => 'Tahan ke karantina',
            self::Keep => 'Tetap dipakai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Hold => 'warning',
            self::Keep => 'gray',
        };
    }
}
