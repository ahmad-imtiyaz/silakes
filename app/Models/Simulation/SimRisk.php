<?php

namespace App\Models\Simulation;

use App\Enums\ResidualStatus;
use App\Enums\RiskLevel;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris register risiko (RSK-): proses, risiko, sebab, dampak, kendali, tingkat risiko awal & residual.
 */
#[Fillable(['sim_workspace_id', 'risk_number', 'sim_quality_unit_id', 'process', 'risk', 'cause', 'impact_text', 'existing_controls', 'likelihood', 'impact', 'score', 'level', 'residual_likelihood', 'residual_impact', 'residual_score', 'residual_level', 'residual_status', 'residual_note', 'owner_employee_id', 'created_by', 'creator_sim_role', 'is_history'])]
class SimRisk extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'likelihood' => 'integer',
            'impact' => 'integer',
            'score' => 'integer',
            'level' => RiskLevel::class,
            'residual_likelihood' => 'integer',
            'residual_impact' => 'integer',
            'residual_score' => 'integer',
            'residual_level' => RiskLevel::class,
            'residual_status' => ResidualStatus::class,
            'is_history' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimQualityUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(SimQualityUnit::class, 'sim_quality_unit_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'owner_employee_id');
    }
}
