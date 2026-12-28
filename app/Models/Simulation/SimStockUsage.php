<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemakaian barang di unit pemakai (dokumen Bu Arum: "Catat pemakaian di unit"; bahan biaya unit U-05B).
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'usage_number', 'sim_stock_location_id', 'sim_item_id', 'quantity', 'purpose', 'used_at', 'used_by', 'user_sim_role'])]
class SimStockUsage extends Model
{
    use BelongsToWorkspace;

    /** Nilai reference_type di kartu stok untuk dokumen ini. */
    public const REFERENCE = 'stock_usage';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }
}
