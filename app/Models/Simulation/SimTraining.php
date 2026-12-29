<?php

namespace App\Models\Simulation;

use App\Enums\TrainingKind;
use App\Enums\TrainingStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kegiatan pelatihan (PLT-; riwayat paket PLT-H01…): disusun Bagian SDM, disetujui Pimpinan, hasil per
 * peserta dicatat Bagian SDM. Peserta lulus mendapat jam pelatihan dan, bila ada, sertifikat di register dokumen.
 */
#[Fillable(['sim_workspace_id', 'training_number', 'title', 'kind', 'organizer', 'starts_on', 'ends_on', 'hours', 'certificate_name', 'certificate_valid_years', 'cost', 'notes', 'status', 'is_history', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'completed_by', 'completer_sim_role', 'completed_at'])]
class SimTraining extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => TrainingKind::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'hours' => 'float',
            'certificate_valid_years' => 'integer',
            'cost' => 'float',
            'status' => TrainingStatus::class,
            'is_history' => 'boolean',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === TrainingStatus::Draft;
    }

    public function producesCertificate(): bool
    {
        return $this->certificate_name !== null;
    }

    /**
     * @return HasMany<SimTrainingParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(SimTrainingParticipant::class, 'sim_training_id')->orderBy('id');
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
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
