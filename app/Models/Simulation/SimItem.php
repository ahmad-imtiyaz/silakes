<?php

namespace App\Models\Simulation;

use App\Enums\ItemCategory;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Data barang U-05C (dokumen Bu Arum: "kode, kategori, satuan dan konversi kemasan, pemasok,
 * gudang, lokasi rak, dan batas stok minimum"). Semua jumlah disimpan dalam satuan dasar.
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'category', 'sim_account_id', 'base_unit', 'package_unit', 'package_size', 'has_expiry', 'default_supplier_id', 'warehouse_id', 'rack', 'min_stock', 'max_stock', 'is_active'])]
class SimItem extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ItemCategory::class,
            'package_size' => 'integer',
            'has_expiry' => 'boolean',
            'min_stock' => 'integer',
            'max_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Mis. "1 box = 10 bungkus"; null bila barang tidak punya kemasan lain. */
    /** Isi kode batang label barang (Tahap 3): kode barang. */
    public function barcode(): string
    {
        return $this->code;
    }

    public function conversionLabel(): ?string
    {
        return $this->package_unit !== null && $this->package_size > 1
            ? "1 {$this->package_unit} = {$this->package_size} {$this->base_unit}"
            : null;
    }

    /**
     * Ubah jumlah yang diisi per kemasan ke satuan dasar (mis. 10 box kasa = 100 bungkus).
     * Semua jumlah disimpan dalam satuan dasar.
     */
    public function toBaseQuantity(int $quantity, bool $inPackages): int
    {
        return $inPackages ? $quantity * max(1, $this->package_size) : $quantity;
    }

    /** Mis. "100 bungkus (10 box)". */
    public function quantityLabel(int $quantity): string
    {
        $label = number_format($quantity, 0, ',', '.').' '.$this->base_unit;

        if ($this->package_unit !== null && $this->package_size > 1 && $quantity !== 0 && $quantity % $this->package_size === 0) {
            $label .= ' ('.number_format(intdiv($quantity, $this->package_size), 0, ',', '.')." {$this->package_unit})";
        }

        return $label;
    }

    /**
     * @return BelongsTo<SimSupplier, $this>
     */
    public function defaultSupplier(): BelongsTo
    {
        return $this->belongsTo(SimSupplier::class, 'default_supplier_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'warehouse_id');
    }

    /**
     * @return HasMany<SimStockBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(SimStockBatch::class);
    }

    /**
     * @return HasMany<SimStockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(SimStockMovement::class);
    }

    /**
     * Akun belanja barang ini (U-05B): dasar pembebanan pesanan ke anggaran.
     *
     * @return BelongsTo<SimAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SimAccount::class, 'sim_account_id')->withTrashed();
    }
}
