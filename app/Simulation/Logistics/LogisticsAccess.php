<?php

namespace App\Simulation\Logistics;

use App\Enums\ItemCategory;
use App\Enums\SimAbility;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\SimGate;
use Illuminate\Database\Eloquent\Collection;

/**
 * Siapa yang boleh membuka dan mengubah halaman logistik U-05C. Semua peran logistik (dan Bagian
 * Keuangan, dosen pengampu) bisa melihat; tombol ubah mengikuti kewenangan per gudang/lokasi.
 */
final class LogisticsAccess
{
    /** Boleh membuka menu Logistik (U-05C). */
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewStock);
    }

    /** Boleh membuka Dasbor Persediaan dan laporan bulanan (termasuk Pimpinan). */
    public static function canOpenDashboard(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewInventoryDashboard);
    }

    /**
     * Lokasi stok tempat peran aktif boleh mencatat (untuk formulir opname dan tahan stok).
     *
     * @return Collection<int, SimStockLocation>
     */
    public static function manageableLocations(): Collection
    {
        return SimStockLocation::query()->orderBy('id')->get()->filter(fn (SimStockLocation $location) => self::canManageAt($location))->values();
    }

    /** Boleh mencatat transaksi di lokasi ini (gudang sesuai kategorinya, unit oleh Unit Pemakai). */
    public static function canManageAt(SimStockLocation $location): bool
    {
        $ability = $location->manageAbility();

        return $ability !== null && app(SimGate::class)->allows($ability);
    }

    /** Boleh mengubah data barang kategori ini. */
    public static function canManageCategory(ItemCategory $category): bool
    {
        return app(SimGate::class)->allows($category->warehouseCategory()->ability());
    }

    /**
     * Kategori barang yang boleh diubah peran aktif (untuk formulir data barang).
     *
     * @return list<ItemCategory>
     */
    public static function manageableCategories(): array
    {
        return array_values(array_filter(ItemCategory::cases(), fn (ItemCategory $category) => self::canManageCategory($category)));
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
