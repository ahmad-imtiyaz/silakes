<?php

namespace App\Models\Simulation;

use App\Enums\ProgramEvaluationStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembar evaluasi (EVL-) satu indikator program untuk satu bulan: target vs realisasi per desa,
 * kendala, hasil lokakarya mini, dan rencana tindak lanjut (RTL).
 */
#[Fillable(['sim_workspace_id', 'evaluation_number', 'sim_program_indicator_id', 'period_start', 'meeting_on', 'meeting_notes', 'status', 'prepared_by', 'preparer_sim_role', 'finalized_by', 'finalizer_sim_role', 'finalized_at'])]
class SimProgramEvaluation extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'meeting_on' => 'date',
            'status' => ProgramEvaluationStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    public function isFinal(): bool
    {
        return $this->status === ProgramEvaluationStatus::Final;
    }

    /** Nama bulan yang dievaluasi, mis. "Januari 2027". */
    public function periodLabel(): string
    {
        return $this->period_start->translatedFormat('F Y');
    }

    /**
     * @return BelongsTo<SimProgramIndicator, $this>
     */
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(SimProgramIndicator::class, 'sim_program_indicator_id');
    }

    /**
     * @return HasMany<SimProgramEvaluationLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimProgramEvaluationLine::class)->orderBy('id');
    }

    /**
     * @return HasMany<SimFollowUpAction, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(SimFollowUpAction::class)->orderBy('id');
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
