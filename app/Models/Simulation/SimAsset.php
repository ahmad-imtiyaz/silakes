<?php

namespace App\Models\Simulation;

use App\Enums\AssetCondition;
use App\Enums\AssetGroup;
use App\Enums\AssetStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Aset tetap fiktif U-05C (Tahap 3, rancangan 18 bagian E): alat & peralatan yang dipakai bertahun-tahun.
 * Dibentuk dari penerimaan barang bertanda aset (satu aset per unit barang) atau dari paket data,
 * ditempatkan ke unit lewat mutasi, disusutkan garis lurus per bulan, dan dihapus dengan persetujuan.
 * Nomor aset = isi kode batang label aset.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'asset_number', 'sim_item_id', 'name', 'asset_group', 'serial_number', 'sim_stock_location_id', 'sim_goods_receipt_line_id', 'acquired_on', 'acquisition_cost', 'useful_life_months', 'residual_value', 'condition', 'status', 'disposed_on', 'notes'])]
class SimAsset extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'asset_group' => AssetGroup::class,
            'acquired_on' => 'date',
            'acquisition_cost' => 'decimal:2',
            'useful_life_months' => 'integer',
            'residual_value' => 'decimal:2',
            'condition' => AssetCondition::class,
            'status' => AssetStatus::class,
            'disposed_on' => 'date',
        ];
    }

    /** Isi kode batang label aset (Tahap 3): nomor aset. */
    public function barcode(): string
    {
        return $this->asset_number;
    }

    public function isDisposed(): bool
    {
        return $this->status === AssetStatus::Disposed;
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return BelongsTo<SimGoodsReceiptLine, $this>
     */
    public function receiptLine(): BelongsTo
    {
        return $this->belongsTo(SimGoodsReceiptLine::class, 'sim_goods_receipt_line_id');
    }

    /**
     * @return HasMany<SimAssetMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(SimAssetMovement::class, 'sim_asset_id')->orderBy('moved_at')->orderBy('id');
    }

    /**
     * @return HasMany<SimAssetDisposal, $this>
     */
    public function disposals(): HasMany
    {
        return $this->hasMany(SimAssetDisposal::class, 'sim_asset_id')->orderBy('id');
    }

    /**
     * @return HasMany<SimAssetDepreciation, $this>
     */
    public function depreciations(): HasMany
    {
        return $this->hasMany(SimAssetDepreciation::class, 'sim_asset_id');
    }
}
