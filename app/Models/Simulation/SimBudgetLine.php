<?php

namespace App\Models\Simulation;

use App\Enums\FundingSource;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris usulan anggaran: akun belanja, uraian, volume × harga satuan, sumber dana.
 */
#[Fillable(['sim_workspace_id', 'sim_budget_id', 'sim_account_id', 'description', 'volume', 'unit', 'unit_price', 'amount', 'funding_source'])]
class SimBudgetLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'volume' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'funding_source' => FundingSource::class,
        ];
    }

    /**
     * @return BelongsTo<SimBudget, $this>
     */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(SimBudget::class, 'sim_budget_id');
    }

    /**
     * @return BelongsTo<SimAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SimAccount::class, 'sim_account_id')->withTrashed();
    }
}
