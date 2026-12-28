<?php

namespace App\Models\Simulation;

use App\Enums\CostLineKind;
use App\Enums\CostLineSource;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris lembar biaya. Langsung: allocated_amount = amount. Bersama: allocated_amount =
 * amount × base_value ÷ base_total (dibulatkan ke rupiah).
 */
#[Fillable(['sim_workspace_id', 'sim_cost_sheet_id', 'kind', 'sim_account_id', 'description', 'amount', 'allocation_base', 'base_value', 'base_total', 'allocated_amount', 'source', 'source_meta'])]
class SimCostSheetLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CostLineKind::class,
            'amount' => 'decimal:2',
            'base_value' => 'decimal:2',
            'base_total' => 'decimal:2',
            'allocated_amount' => 'decimal:2',
            'source' => CostLineSource::class,
            'source_meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<SimCostSheet, $this>
     */
    public function sheet(): BelongsTo
    {
        return $this->belongsTo(SimCostSheet::class, 'sim_cost_sheet_id');
    }

    /**
     * @return BelongsTo<SimAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SimAccount::class, 'sim_account_id')->withTrashed();
    }
}
