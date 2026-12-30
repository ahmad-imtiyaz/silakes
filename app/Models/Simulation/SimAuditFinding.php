<?php

namespace App\Models\Simulation;

use App\Enums\FindingCategory;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Temuan audit (TMU-) + rekomendasi; ditindaklanjuti lewat tindak lanjut perbaikan yang diverifikasi Auditor.
 */
#[Fillable(['sim_workspace_id', 'sim_audit_id', 'finding_number', 'sim_audit_criterion_id', 'category', 'description', 'recommendation', 'created_by', 'creator_sim_role'])]
class SimAuditFinding extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => FindingCategory::class,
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
}
