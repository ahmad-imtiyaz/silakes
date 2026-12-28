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
#[Fillable(['sim_workspace_id', 'code', 'name', 'contact', 'address'])]
class SimSupplier extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return HasMany<SimItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SimItem::class, 'default_supplier_id');
    }

    /**
     * @return HasMany<SimPurchaseOrder, $this>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(SimPurchaseOrder::class);
    }
}
