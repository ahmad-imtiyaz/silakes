<?php

namespace App\Models\Simulation;

use App\Enums\StockMovementType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris kartu stok: gerakan satu bets di satu lokasi, dengan saldo barang di lokasi itu
 * sesudahnya. Baris tidak pernah diubah atau dihapus; koreksi selalu berupa baris baru.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'sim_item_id', 'sim_stock_location_id', 'sim_stock_batch_id', 'type', 'quantity', 'balance_after', 'unit_cost', 'reference_type', 'reference_id', 'reference_number', 'note', 'moved_at', 'user_id', 'sim_role'])]
class SimStockMovement extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'balance_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'moved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return BelongsTo<SimStockBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(SimStockBatch::class, 'sim_stock_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
