<?php

namespace App\Models\Simulation;

use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RUK (RUK-) atau RPK (RPK-) satu program untuk satu tahun. RPK disusun dari RUK yang disetujui.
 */
#[Fillable(['sim_workspace_id', 'plan_number', 'type', 'sim_program_id', 'year', 'source_plan_id', 'status', 'notes', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note'])]
class SimActivityPlan extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityPlanType::class,
            'status' => ActivityPlanStatus::class,
            'year' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimProgram, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(SimProgram::class, 'sim_program_id');
    }

    /**
     * @return BelongsTo<SimActivityPlan, $this>
     */
    public function sourcePlan(): BelongsTo
    {
        return $this->belongsTo(SimActivityPlan::class, 'source_plan_id');
    }

    /**
     * @return HasMany<SimActivityPlanLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimActivityPlanLine::class)->orderBy('position')->orderBy('id');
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
