<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris lembar evaluasi per desa: target, angka realisasi (dibekukan saat final), dan kendala.
 */
#[Fillable(['sim_workspace_id', 'sim_program_evaluation_id', 'sim_region_id', 'target_percent', 'numerator', 'denominator', 'visits', 'coverage', 'constraints'])]
class SimProgramEvaluationLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_percent' => 'decimal:2',
            'numerator' => 'integer',
            'denominator' => 'integer',
            'visits' => 'integer',
            'coverage' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<SimProgramEvaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(SimProgramEvaluation::class, 'sim_program_evaluation_id');
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }
}
