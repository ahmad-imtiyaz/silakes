<?php

namespace App\Models\Simulation;

use App\Enums\RcaStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lembar RCA (analisis akar masalah) satu insiden terpilih: kronologi, faktor penyebab + bukti, analisis "mengapa", akar masalah, rekomendasi.
 */
#[Fillable(['sim_workspace_id', 'rca_number', 'sim_incident_id', 'team', 'timeline', 'causes', 'whys', 'root_cause', 'recommendation', 'status', 'finalized_by', 'finalizer_sim_role', 'finalized_at'])]
class SimRcaSheet extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'timeline' => 'array',
            'causes' => 'array',
            'whys' => 'array',
            'status' => RcaStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimIncident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(SimIncident::class, 'sim_incident_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
