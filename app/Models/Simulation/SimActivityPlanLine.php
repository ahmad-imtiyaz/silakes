<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Baris kegiatan RUK (bulan pelaksanaan) atau RPK (tanggal pelaksanaan): tujuan, target, lokasi,
 * pelaksana, dan kebutuhan biaya fiktif. Baris RPK menunjuk baris RUK asalnya (penelusuran).
 *
 * @property list<int>|null $planned_months
 */
#[Fillable(['sim_workspace_id', 'sim_activity_plan_id', 'ruk_line_id', 'position', 'activity_kind', 'name', 'objective', 'target_value', 'target_unit', 'sim_region_id', 'sim_network_unit_id', 'location', 'planned_months', 'planned_on', 'executor_employee_id', 'cost_estimate', 'notes'])]
class SimActivityPlanLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'target_value' => 'decimal:2',
            'planned_months' => 'array',
            'planned_on' => 'date',
            'cost_estimate' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SimActivityPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SimActivityPlan::class, 'sim_activity_plan_id');
    }

    /**
     * @return BelongsTo<SimActivityPlanLine, $this>
     */
    public function rukLine(): BelongsTo
    {
        return $this->belongsTo(SimActivityPlanLine::class, 'ruk_line_id');
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }

    /**
     * @return BelongsTo<SimNetworkUnit, $this>
     */
    public function networkUnit(): BelongsTo
    {
        return $this->belongsTo(SimNetworkUnit::class, 'sim_network_unit_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function executor(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'executor_employee_id');
    }

    /**
     * @return HasMany<SimProgramActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(SimProgramActivity::class);
    }
}
