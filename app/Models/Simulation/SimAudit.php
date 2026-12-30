<?php

namespace App\Models\Simulation;

use App\Enums\AuditStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Audit mutu internal (AUD-): jadwal, lingkup, kriteria, sampel, hasil per sampel × kriteria, temuan, kesimpulan.
 */
#[Fillable(['sim_workspace_id', 'audit_number', 'title', 'sim_quality_unit_id', 'scope', 'scheduled_on', 'sample_note', 'status', 'conclusion', 'created_by', 'creator_sim_role', 'reported_by', 'reported_at', 'closed_by', 'closed_at', 'is_history'])]
class SimAudit extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_on' => 'date',
            'status' => AuditStatus::class,
            'reported_at' => 'datetime',
            'closed_at' => 'datetime',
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
     * @return HasMany<SimAuditCriterion, $this>
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(SimAuditCriterion::class, 'sim_audit_id')->orderBy('position');
    }

    /**
     * @return HasMany<SimAuditSample, $this>
     */
    public function samples(): HasMany
    {
        return $this->hasMany(SimAuditSample::class, 'sim_audit_id')->orderBy('position');
    }

    /**
     * @return HasMany<SimAuditResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(SimAuditResult::class, 'sim_audit_id');
    }

    /**
     * @return HasMany<SimAuditFinding, $this>
     */
    public function findings(): HasMany
    {
        return $this->hasMany(SimAuditFinding::class, 'sim_audit_id')->orderBy('id');
    }
}
