<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu sasaran kerja dalam penilaian kinerja: dari hasil kerja uraian jabatan atau sasaran tambahan,
 * dengan target dan realisasi yang diisi Kepala Unit. Capaian = min(realisasi ÷ target, 1) × 100.
 */
#[Fillable(['sim_workspace_id', 'sim_performance_review_id', 'position', 'description', 'output_unit', 'target', 'actual', 'from_job_description'])]
class SimPerformanceGoal extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'target' => 'float',
            'actual' => 'float',
            'from_job_description' => 'boolean',
        ];
    }

    /** Capaian 0–100 (kosong bila realisasi belum diisi). */
    public function achievement(): ?float
    {
        if ($this->actual === null || $this->target <= 0) {
            return null;
        }

        return round(min($this->actual / $this->target, 1.0) * 100, 2);
    }

    /**
     * @return BelongsTo<SimPerformanceReview, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(SimPerformanceReview::class, 'sim_performance_review_id');
    }
}
