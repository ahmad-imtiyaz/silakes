<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis pusat biaya U-05B: penghasil pendapatan, penunjang, atau administrasi.
 */
enum CostCenterType: string
{
    use HasOptions;

    case Revenue = 'revenue';
    case Support = 'support';
    case Administrative = 'administrative';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Pusat pendapatan',
            self::Support => 'Penunjang',
            self::Administrative => 'Administrasi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Revenue => 'success',
            self::Support => 'info',
            self::Administrative => 'gray',
        };
    }
}
