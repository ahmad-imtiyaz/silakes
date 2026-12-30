<?php

namespace App\Models\Simulation;

use App\Enums\AuditResult;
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

    /**
     * Kepatuhan = sesuai ÷ (sesuai + tidak sesuai) × 100; "tidak berlaku" tidak dihitung. Null bila belum ada isian.
     * Butuh relasi results termuat (atau dimuat di sini).
     *
     * @return array{conforming: int, nonconforming: int, not_applicable: int, filled: int, expected: int, percent: float|null}
     */
    public function compliance(?int $criterionId = null): array
    {
        $results = $this->results->when($criterionId !== null, fn ($rows) => $rows->where('sim_audit_criterion_id', $criterionId));
        $yes = $results->where('result', AuditResult::Conforming)->count();
        $no = $results->where('result', AuditResult::Nonconforming)->count();

        return [
            'conforming' => $yes,
            'nonconforming' => $no,
            'not_applicable' => $results->where('result', AuditResult::NotApplicable)->count(),
            'filled' => $results->count(),
            'expected' => ($criterionId !== null ? 1 : $this->criteria->count()) * $this->samples->count(),
            'percent' => $yes + $no > 0 ? round($yes / ($yes + $no) * 100, 2) : null,
        ];
    }
}
