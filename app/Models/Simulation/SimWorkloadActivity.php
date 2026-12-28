<?php

namespace App\Models\Simulation;

use App\Enums\WorkloadActivityKind;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris lembar ABK: kegiatan pokok (volume setahun × norma waktu) atau tugas penunjang
 * (frekuensi setahun × waktu per kegiatan).
 */
#[Fillable(['sim_workspace_id', 'sim_workload_analysis_id', 'kind', 'name', 'volume', 'output_unit', 'minutes_per_unit'])]
class SimWorkloadActivity extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => WorkloadActivityKind::class,
            'volume' => 'float',
            'minutes_per_unit' => 'float',
        ];
    }

    /**
     * @return BelongsTo<SimWorkloadAnalysis, $this>
     */
    public function analysis(): BelongsTo
    {
        return $this->belongsTo(SimWorkloadAnalysis::class, 'sim_workload_analysis_id');
    }
}
