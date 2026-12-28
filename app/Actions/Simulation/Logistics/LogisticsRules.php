<?php

namespace App\Actions\Simulation\Logistics;

use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\SimContext;

/**
 * Aturan bersama action logistik: kewenangan per lokasi stok dan perapian teks isian.
 */
final class LogisticsRules
{
    /**
     * Gudang Farmasi hanya oleh Petugas Gudang Farmasi, Gudang Umum oleh Petugas Gudang Umum,
     * lokasi unit oleh Unit Pemakai. Karantina tidak bisa dikeluarkan lewat transaksi biasa.
     */
    public static function authorizeAt(SimContext $sim, SimStockLocation $location): void
    {
        $sim->assertInWorkspace($location);

        $ability = $location->manageAbility()
            ?? throw new BusinessRuleException("Stok di {$location->name} tertahan dan tidak bisa dikeluarkan lewat transaksi ini.");

        $sim->authorize($ability);
    }

    /** Teks isian yang dirapikan; kosong menjadi null. */
    public static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
