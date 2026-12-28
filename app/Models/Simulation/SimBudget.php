<?php

namespace App\Models\Simulation;

use App\Enums\BudgetStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Usulan anggaran satu pusat biaya untuk satu tahun anggaran (dokumen Bu Arum: "Isi usulan per unit
 * dan periode, volume, harga satuan, sumber dana, serta persetujuan"). Baris yang disetujui = pagu.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'budget_number', 'sim_cost_center_id', 'fiscal_year', 'status', 'proposed_by', 'proposer_sim_role', 'submitted_at', 'decided_by', 'decided_at', 'decision_note', 'notes'])]
class SimBudget extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BudgetStatus::class,
            'fiscal_year' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** Jumlah usulan = Σ jumlah baris (volume × harga satuan). */
    public function total(): float
    {
        return round((float) $this->lines->sum(fn (SimBudgetLine $line) => (float) $line->amount), 2);
    }

    /**
     * @return HasMany<SimBudgetLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimBudgetLine::class);
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
