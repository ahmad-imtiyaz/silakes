<?php

namespace App\Models\Simulation;

use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\InvestigationKind;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Laporan insiden keselamatan pasien fiktif (INS-). Pasien ditulis sebagai kode kasus latihan; detail hanya untuk pelapor, Tim Mutu, Pimpinan, dan dosen.
 */
#[Fillable(['sim_workspace_id', 'incident_number', 'case_code', 'sim_patient_id', 'sim_quality_unit_id', 'occurred_at', 'reported_at', 'review_due_at', 'reported_type', 'incident_type', 'chronology', 'immediate_action', 'reporter_id', 'reporter_sim_role', 'reporter_label', 'status', 'impact', 'probability', 'grade', 'investigation', 'review_note', 'reviewed_by', 'reviewer_sim_role', 'reviewed_at', 'simple_findings', 'closing_note', 'closed_by', 'closed_at', 'is_history'])]
class SimIncident extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'reported_at' => 'datetime',
            'review_due_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'closed_at' => 'datetime',
            'reported_type' => IncidentType::class,
            'incident_type' => IncidentType::class,
            'status' => IncidentStatus::class,
            'grade' => IncidentGrade::class,
            'investigation' => InvestigationKind::class,
            'impact' => 'integer',
            'probability' => 'integer',
            'is_history' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimPatient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(SimPatient::class, 'sim_patient_id');
    }

    /**
     * @return BelongsTo<SimQualityUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(SimQualityUnit::class, 'sim_quality_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasOne<SimRcaSheet, $this>
     */
    public function rca(): HasOne
    {
        return $this->hasOne(SimRcaSheet::class, 'sim_incident_id');
    }

    /** Telaah awal lewat 2 × 24 jam: belum ditelaah setelah tenggat, atau ditelaah sesudah tenggat. */
    public function isReviewLate(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return $this->reviewed_at === null ? $now->gt($this->review_due_at) : $this->reviewed_at->gt($this->review_due_at);
    }
}
