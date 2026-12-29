<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris penetapan penyusutan per aset: penyusutan bulan itu, akumulasi, nilai buku, dan pusat biaya
 * (dari lokasi aset saat ditetapkan). `month_number` = bulan ke-berapa sejak perolehan.
 */
#[Fillable(['sim_workspace_id', 'sim_depreciation_run_id', 'sim_asset_id', 'sim_stock_location_id', 'sim_cost_center_id', 'month_number', 'amount', 'accumulated', 'book_value'])]
class SimAssetDepreciation extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month_number' => 'integer',
            'amount' => 'decimal:2',
            'accumulated' => 'decimal:2',
            'book_value' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SimDepreciationRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(SimDepreciationRun::class, 'sim_depreciation_run_id');
    }

    /**
     * @return BelongsTo<SimAsset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(SimAsset::class, 'sim_asset_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id');
    }
}
