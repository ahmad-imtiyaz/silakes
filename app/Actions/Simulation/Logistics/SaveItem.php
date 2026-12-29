<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\AssetGroup;
use App\Enums\ItemCategory;
use App\Enums\StorageCondition;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplier;
use App\Simulation\SimContext;

/**
 * Petugas gudang menambah atau mengubah data barang sesuai gudangnya (dokumen Bu Arum: "Catat kode,
 * kategori, satuan dan konversi kemasan, pemasok, gudang, lokasi rak, dan batas stok minimum").
 * Barang Farmasi & BMHP oleh Petugas Gudang Farmasi, barang Umum oleh Petugas Gudang Umum.
 *
 * Tahap 3: kondisi simpan (suhu ruang / dingin 2–8 °C) + catatan stabilitas fiktif, dan tanda **aset**
 * (kelompok aset, umur manfaat, nilai sisa bawaan). Barang aset hanya barang Umum, tanpa kedaluwarsa,
 * kemasan, maupun stok minimum/maksimum: penerimaannya membentuk aset, bukan stok.
 */
class SaveItem
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{code: string, name: string, category: string, base_unit: string, package_unit?: ?string, package_size?: int, has_expiry: bool, default_supplier_id?: ?int, warehouse_id: int, rack?: ?string, min_stock: int, max_stock?: int|string|null, storage_condition?: ?string, stability_note?: ?string, is_asset?: bool, asset_group?: ?string, useful_life_months?: int|string|null, residual_value?: int|float|string|null, is_active?: bool}  $data
     */
    public function handle(array $data, ?SimItem $item = null): SimItem
    {
        $category = ItemCategory::tryFrom($data['category']) ?? throw new BusinessRuleException('Kategori barang tidak dikenal.');
        $this->sim->authorize($category->warehouseCategory()->ability());

        if ($item !== null) {
            $this->sim->assertInWorkspace($item);
            $this->sim->authorize($item->category->warehouseCategory()->ability());
        }

        $code = strtoupper(trim($data['code']));
        $name = trim($data['name']);
        $baseUnit = trim($data['base_unit']);
        $packageUnit = trim((string) ($data['package_unit'] ?? ''));
        $packageSize = $packageUnit === '' ? 1 : (int) ($data['package_size'] ?? 1);

        if ($code === '' || $name === '' || $baseUnit === '') {
            throw new BusinessRuleException('Kode, nama, dan satuan dasar barang wajib diisi.');
        }

        if ($packageUnit !== '' && $packageSize < 2) {
            throw new BusinessRuleException("Isi per {$packageUnit} minimal 2 {$baseUnit}. Kosongkan satuan kemasan bila barang tidak punya kemasan lain.");
        }

        if ((int) $data['min_stock'] < 0) {
            throw new BusinessRuleException('Stok minimum tidak boleh negatif.');
        }

        // Isian yang tidak dikirim formulir tetap memakai nilai lama.
        $maxStock = ! array_key_exists('max_stock', $data) ? $item?->max_stock
            : ($data['max_stock'] === null || $data['max_stock'] === '' ? null : (int) $data['max_stock']);

        if ($maxStock !== null && $maxStock < (int) $data['min_stock']) {
            throw new BusinessRuleException('Stok maksimum tidak boleh lebih kecil dari stok minimum.');
        }

        $taken = SimItem::withTrashed()->where('code', $code)
            ->when($item, fn ($q) => $q->whereKeyNot($item?->id))
            ->exists();

        if ($taken) {
            throw new BusinessRuleException("Kode barang {$code} sudah dipakai.");
        }

        $warehouse = SimStockLocation::query()->find($data['warehouse_id']);

        if ($warehouse === null || ! $warehouse->isWarehouse() || $warehouse->category !== $category->warehouseCategory()) {
            throw new BusinessRuleException("Barang kategori {$category->label()} disimpan di {$category->warehouseCategory()->label()}.");
        }

        $supplierId = $data['default_supplier_id'] ?? null;

        $development = $this->developmentFields($data, $item, $category);

        if ($development['is_asset']) {
            $packageUnit = '';
            $packageSize = 1;
            $data['has_expiry'] = false;
            $data['min_stock'] = 0;
            $maxStock = null;
        }

        if ($supplierId !== null && ! SimSupplier::query()->whereKey($supplierId)->exists()) {
            throw new BusinessRuleException('Pemasok tidak ditemukan.');
        }

        $values = [
            'code' => $code,
            'name' => $name,
            'category' => $category,
            'base_unit' => $baseUnit,
            'package_unit' => $packageUnit === '' ? null : $packageUnit,
            'package_size' => $packageSize,
            'has_expiry' => (bool) $data['has_expiry'],
            'default_supplier_id' => $supplierId,
            'warehouse_id' => $warehouse->id,
            'rack' => LogisticsRules::text($data['rack'] ?? null),
            'min_stock' => (int) $data['min_stock'],
            'max_stock' => $maxStock,
            ...$development,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if ($item === null) {
            $item = SimItem::query()->create($values);
            $this->sim->activity->log('item_created', "Menambah barang {$code} {$name}", $item);

            return $item;
        }

        // Setelah barang punya kartu stok, data yang menentukan arti saldo tidak boleh diubah.
        if ($item->is_asset !== $values['is_asset'] && ($item->movements()->exists() || SimAsset::query()->where('sim_item_id', $item->id)->exists())) {
            throw new BusinessRuleException('Barang ini sudah punya kartu stok atau aset, jadi tanda aset tidak bisa diubah. Buat kode barang baru bila memang berbeda.');
        }

        if ($item->movements()->exists()) {
            $locked = [
                'satuan dasar' => $item->base_unit !== $baseUnit,
                'berkedaluwarsa atau tidak' => $item->has_expiry !== $values['has_expiry'],
                'gudang' => $item->warehouse_id !== $warehouse->id,
            ];
            $changed = array_keys(array_filter($locked));

            if ($changed !== []) {
                throw new BusinessRuleException('Barang ini sudah punya kartu stok, jadi '.implode(', ', $changed).' tidak bisa diubah. Buat kode barang baru bila memang berbeda.');
            }
        }

        $item->update($values);
        $this->sim->activity->log('item_updated', "Mengubah data barang {$code} {$name}", $item, ['changes' => array_keys($item->getChanges())]);

        return $item;
    }

    /**
     * Isian Tahap 3. Isian yang tidak dikirim formulir tetap memakai nilai lama.
     *
     * @param  array<string, mixed>  $data
     * @return array{storage_condition: StorageCondition, stability_note: ?string, is_asset: bool, asset_group: ?AssetGroup, useful_life_months: ?int, residual_value: ?float}
     */
    private function developmentFields(array $data, ?SimItem $item, ItemCategory $category): array
    {
        $isAsset = array_key_exists('is_asset', $data) ? (bool) $data['is_asset'] : (bool) $item?->is_asset;
        $storage = array_key_exists('storage_condition', $data)
            ? (StorageCondition::tryFrom((string) $data['storage_condition']) ?? throw new BusinessRuleException('Pilih kondisi simpan barang.'))
            : ($item?->storage_condition ?? StorageCondition::Room);
        $note = array_key_exists('stability_note', $data) ? LogisticsRules::text($data['stability_note'] === null ? null : (string) $data['stability_note']) : $item?->stability_note;

        if ($note !== null && mb_strlen($note) > 255) {
            throw new BusinessRuleException('Catatan stabilitas paling panjang 255 karakter.');
        }

        if (! $isAsset) {
            return ['storage_condition' => $storage, 'stability_note' => $note, 'is_asset' => false, 'asset_group' => null, 'useful_life_months' => null, 'residual_value' => null];
        }

        if ($category !== ItemCategory::General) {
            throw new BusinessRuleException('Barang aset dicatat sebagai barang Umum (dikelola Petugas Gudang Umum).');
        }

        $group = array_key_exists('asset_group', $data)
            ? AssetGroup::tryFrom((string) $data['asset_group'])
            : $item?->asset_group;
        $life = array_key_exists('useful_life_months', $data) ? (int) $data['useful_life_months'] : (int) $item?->useful_life_months;
        $residual = array_key_exists('residual_value', $data)
            ? ($data['residual_value'] === null || $data['residual_value'] === '' ? 0.0 : round((float) $data['residual_value'], 2))
            : (float) $item?->residual_value;

        if ($group === null) {
            throw new BusinessRuleException('Pilih kelompok aset.');
        }

        if ($life < 12 || $life > 360) {
            throw new BusinessRuleException('Umur manfaat aset diisi dalam bulan, antara 12 dan 360 bulan.');
        }

        if ($residual < 0) {
            throw new BusinessRuleException('Nilai sisa aset tidak boleh negatif.');
        }

        return ['storage_condition' => StorageCondition::Room, 'stability_note' => $note, 'is_asset' => true, 'asset_group' => $group, 'useful_life_months' => $life, 'residual_value' => $residual];
    }
}
