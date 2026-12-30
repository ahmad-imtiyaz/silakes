<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Butir kriteria daftar periksa audit.
 */
#[Fillable(['sim_workspace_id', 'sim_audit_id', 'position', 'criterion', 'reference'])]
class SimAuditCriterion extends Model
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
}
