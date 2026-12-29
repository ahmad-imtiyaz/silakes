<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pemasok fiktif (U-05C).
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'contact', 'address', 'lead_time_days'])]
class SimSupplier extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['lead_time_days' => 7];

    /**
     * @return HasMany<SimItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SimItem::class, 'default_supplier_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lead_time_days' => 'integer'];
    }

    /**
     * @return HasMany<SimSupplierEvaluation, $this>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(SimSupplierEvaluation::class);
    }

    /**
     * @return HasMany<SimPurchaseOrder, $this>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(SimPurchaseOrder::class);
    }
}
