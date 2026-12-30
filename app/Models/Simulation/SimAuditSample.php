<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sampel audit (teks bebas atau tautan kunjungan di ruang ini).
 */
#[Fillable(['sim_workspace_id', 'sim_audit_id', 'position', 'label', 'sim_visit_id'])]
class SimAuditSample extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimAudit, $this>
     */
    public function audit(): BelongsTo
    {
        return $this->belongsTo(SimAudit::class, 'sim_audit_id');
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }
}
