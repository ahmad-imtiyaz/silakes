<?php

namespace App\Models\Simulation;

use App\Enums\QualityActionKind;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tindak lanjut perbaikan (TLP-) dari indikator, insiden, RCA, temuan audit, risiko, FMEA, atau manual: PJ + tenggat → bukti pelaksanaan → penilaian efektivitas.
 */
#[Fillable(['sim_workspace_id', 'action_number', 'source_type', 'source_id', 'source_label', 'kind', 'title', 'description', 'sim_quality_unit_id', 'pic_employee_id', 'due_on', 'original_due_on', 'status', 'evidence', 'evidence_doc_number', 'evidence_by', 'evidence_sim_role', 'evidence_at', 'completed_at', 'effectiveness_note', 'verified_by', 'verifier_sim_role', 'verified_at', 'closed_on', 'created_by', 'creator_sim_role', 'is_history'])]
class SimQualityAction extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => QualityActionSource::class,
            'kind' => QualityActionKind::class,
            'status' => QualityActionStatus::class,
            'due_on' => 'date',
            'original_due_on' => 'date',
            'evidence_at' => 'datetime',
            'completed_at' => 'datetime',
            'verified_at' => 'datetime',
            'closed_on' => 'date',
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
     * @return BelongsTo<SimEmployee, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'pic_employee_id');
    }

    /**
     * @return HasMany<SimQualityActionEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SimQualityActionEvent::class, 'sim_quality_action_id')->orderBy('id');
    }

    /** Lewat tenggat = tenggat sebelum hari ini dan belum ditutup (rancangan 21 tafsiran 7). */
    public function isOverdue(?CarbonInterface $today = null): bool
    {
        $today ??= now();

        return $this->status !== QualityActionStatus::Closed && $this->due_on->lt($today->copy()->startOfDay());
    }

    /**
     * @param  Builder<SimQualityAction>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', '!=', QualityActionStatus::Closed->value)->whereDate('due_on', '<', today()->toDateString());
    }

    /**
     * @param  Builder<SimQualityAction>  $query
     */
    public function scopeFromSource(Builder $query, QualityActionSource $source, int|array $ids): void
    {
        $query->where('source_type', $source->value)->whereIn('source_id', (array) $ids);
    }
}
