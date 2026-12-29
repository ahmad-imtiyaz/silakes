<?php

namespace App\Models\Simulation;

use App\Enums\StorageCondition;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Titik pantau suhu U-05C (Tahap 3, rancangan 18 bagian D): satu lemari pendingin atau ruang simpan di
 * satu lokasi stok, dengan batas bawah–atas dan kondisi simpan yang dilayaninya. Bacaan datang dari
 * sensor tiruan (`sensor_events` = kejadian dari paket data, waktu mutlak) atau dicatat manual.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'code', 'name', 'sim_stock_location_id', 'sim_asset_id', 'device_code', 'storage_condition', 'min_temp', 'max_temp', 'interval_minutes', 'sensor_events', 'is_active'])]
class SimTemperaturePoint extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'storage_condition' => StorageCondition::class,
            'min_temp' => 'decimal:1',
            'max_temp' => 'decimal:1',
            'interval_minutes' => 'integer',
            'sensor_events' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isOutOfRange(float $temperature): bool
    {
        return $temperature < (float) $this->min_temp || $temperature > (float) $this->max_temp;
    }

    /** Mis. "2,0–8,0 °C". */
    public function rangeLabel(): string
    {
        return number_format((float) $this->min_temp, 1, ',', '.').'–'.number_format((float) $this->max_temp, 1, ',', '.').' °C';
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return BelongsTo<SimAsset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(SimAsset::class, 'sim_asset_id');
    }

    /**
     * @return HasMany<SimTemperatureReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(SimTemperatureReading::class, 'sim_temperature_point_id');
    }

    /**
     * @return HasMany<SimTemperatureExcursion, $this>
     */
    public function excursions(): HasMany
    {
        return $this->hasMany(SimTemperatureExcursion::class, 'sim_temperature_point_id');
    }
}
