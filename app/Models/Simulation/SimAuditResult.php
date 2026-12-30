<?php

namespace App\Models\Simulation;

use App\Enums\AuditResult;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil satu butir kriteria pada satu sampel audit + bukti.
 */
#[Fillable(['sim_workspace_id', 'sim_audit_id', 'sim_audit_criterion_id', 'sim_audit_sample_id', 'result', 'evidence', 'recorded_by'])]
class SimAuditResult extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => AuditResult::class,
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
     * @return BelongsTo<SimAuditCriterion, $this>
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(SimAuditCriterion::class, 'sim_audit_criterion_id');
    }

    /**
     * @return BelongsTo<SimAuditSample, $this>
     */
    public function sample(): BelongsTo
    {
        return $this->belongsTo(SimAuditSample::class, 'sim_audit_sample_id');
    }
}
