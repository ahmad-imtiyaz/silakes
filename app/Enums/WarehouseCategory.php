<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Dua gudang yang kewenangannya dipisah (dokumen Bu Arum: "Pisahkan lokasi stok dan kewenangan
 * petugas untuk gudang farmasi, gudang umum, dan unit pemakai"; keputusan user 28 Des 2026).
 */
enum WarehouseCategory: string
{
    use HasOptions;

    case Pharmacy = 'pharmacy';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Pharmacy => 'Gudang Farmasi',
            self::General => 'Gudang Umum',
        };
    }

    /** Izin yang dibutuhkan untuk mengelola gudang ini. */
    public function ability(): SimAbility
    {
        return match ($this) {
            self::Pharmacy => SimAbility::ManagePharmacyStock,
            self::General => SimAbility::ManageGeneralStock,
        };
    }

    public function role(): SimRole
    {
        return match ($this) {
            self::Pharmacy => SimRole::PharmacyWarehouse,
            self::General => SimRole::GeneralWarehouse,
        };
    }
}
