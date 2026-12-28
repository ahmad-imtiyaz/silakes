<?php

namespace App\Models\Simulation;

use App\Enums\CostCenterType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pusat biaya U-05B (dokumen Bu Arum: "unit atau pusat biaya"): pemilik anggaran dan lembar biaya.
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'type', 'sim_service_unit_id', 'is_active'])]
class SimCostCenter extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CostCenterType::class,
            'is_active' => 'boolean',
        ];
    }

    public function label(): string
    {
        return "{$this->code} {$this->name}";
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id')->withTrashed();
    }

    /**
     * @return HasMany<SimStockLocation, $this>
     */
    public function stockLocations(): HasMany
    {
        return $this->hasMany(SimStockLocation::class);
    }

    /**
     * @return HasMany<SimServiceType, $this>
     */
    public function serviceTypes(): HasMany
    {
        return $this->hasMany(SimServiceType::class);
    }

    /**
     * @return HasMany<SimBudget, $this>
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(SimBudget::class);
    }
}
