<?php

namespace App\Models\Simulation;

use App\Enums\ProcurementPlanStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rencana kebutuhan satu bulan: saldo + konsumsi bulan lalu + usulan unit → jumlah usulan,
 * disetujui Pemberi Persetujuan, lalu menjadi dasar pesanan ke pemasok.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'plan_number', 'period', 'consumption_month', 'status', 'calculated_at', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_at', 'decided_by', 'decision_note', 'notes'])]
class SimProcurementPlan extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProcurementPlanStatus::class,
            'period' => 'date',
            'consumption_month' => 'date',
            'calculated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** Perkiraan nilai rencana = Σ jumlah usulan × perkiraan harga. */
    public function total(): float
    {
        return round((float) $this->lines->sum(fn (SimProcurementPlanLine $line) => $line->proposed_quantity * (float) $line->unit_price), 2);
    }

    /**
     * @return HasMany<SimProcurementPlanLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimProcurementPlanLine::class);
    }

    /**
     * @return HasMany<SimPurchaseOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(SimPurchaseOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
