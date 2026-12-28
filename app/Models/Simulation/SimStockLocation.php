<?php

namespace App\Models\Simulation;

use App\Enums\SimAbility;
use App\Enums\StockLocationType;
use App\Enums\WarehouseCategory;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lokasi stok U-05C: Gudang Farmasi, Gudang Umum, unit pemakai (IGD, poli, bangsal), karantina.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'code', 'name', 'type', 'category', 'sim_service_unit_id', 'sim_cost_center_id'])]
class SimStockLocation extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockLocationType::class,
            'category' => WarehouseCategory::class,
        ];
    }

    public function isWarehouse(): bool
    {
        return $this->type === StockLocationType::Warehouse;
    }

    public function isUnit(): bool
    {
        return $this->type === StockLocationType::Unit;
    }

    public function isQuarantine(): bool
    {
        return $this->type === StockLocationType::Quarantine;
    }

    /**
     * Izin yang dibutuhkan untuk mengeluarkan atau menahan stok di lokasi ini:
     * gudang sesuai kategorinya, unit pemakai lewat izin unit, karantina tidak bisa.
     */
    public function manageAbility(): ?SimAbility
    {
        return match ($this->type) {
            StockLocationType::Warehouse => $this->category?->ability(),
            StockLocationType::Unit => SimAbility::RequestStock,
            StockLocationType::Quarantine => null,
        };
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return HasMany<SimStockBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(SimStockBatch::class);
    }

    /**
     * @return HasMany<SimItem, $this>
     */
    public function storedItems(): HasMany
    {
        return $this->hasMany(SimItem::class, 'warehouse_id');
    }

    /**
     * Pusat biaya lokasi ini (U-05B): gudang untuk anggaran, unit untuk tarik pemakaian ke lembar biaya.
     *
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }
}
