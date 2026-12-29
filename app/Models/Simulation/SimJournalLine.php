<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris jurnal: satu akun di sisi debit ATAU kredit, dengan pusat biaya untuk akun pendapatan & beban.
 */
#[Fillable(['sim_workspace_id', 'sim_journal_id', 'position', 'sim_account_id', 'sim_cost_center_id', 'debit', 'credit', 'description'])]
class SimJournalLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SimJournal, $this>
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(SimJournal::class, 'sim_journal_id');
    }

    /**
     * @return BelongsTo<SimAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SimAccount::class, 'sim_account_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }
}
