<?php

namespace App\Models\Simulation;

use App\Enums\WorkloadAnalysisStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembar analisis beban kerja (ABK-) satu profesi di satu unit untuk satu tahun, pola ABK Kes:
 * asumsi waktu kerja, kegiatan pokok, tugas penunjang → kebutuhan vs tenaga tersedia, selisih, usulan.
 */
#[Fillable(['sim_workspace_id', 'analysis_number', 'sim_service_unit_id', 'profession', 'year', 'working_days', 'annual_leave_days', 'holiday_days', 'training_days', 'other_absence_days', 'effective_hours_per_day', 'required_staff', 'available_staff', 'proposed_change', 'proposal_note', 'notes', 'status', 'prepared_by', 'preparer_sim_role', 'finalized_by', 'finalized_at'])]
class SimWorkloadAnalysis extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'working_days' => 'integer',
            'annual_leave_days' => 'integer',
            'holiday_days' => 'integer',
            'training_days' => 'integer',
            'other_absence_days' => 'integer',
            'effective_hours_per_day' => 'float',
            'required_staff' => 'float',
            'available_staff' => 'integer',
            'proposed_change' => 'integer',
            'status' => WorkloadAnalysisStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === WorkloadAnalysisStatus::Draft;
    }

    /**
     * Asumsi waktu kerja untuk WorkloadCalculator.
     *
     * @return array{working_days: int, annual_leave_days: int, holiday_days: int, training_days: int, other_absence_days: int, effective_hours_per_day: float}
     */
    public function assumptions(): array
    {
        return [
            'working_days' => $this->working_days,
            'annual_leave_days' => $this->annual_leave_days,
            'holiday_days' => $this->holiday_days,
            'training_days' => $this->training_days,
            'other_absence_days' => $this->other_absence_days,
            'effective_hours_per_day' => $this->effective_hours_per_day,
        ];
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return HasMany<SimWorkloadActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(SimWorkloadActivity::class, 'sim_workload_analysis_id')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
