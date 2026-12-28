<?php

namespace App\Models\Simulation;

use App\Enums\FollowUpStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rencana tindak lanjut (RTL-) dari lembar evaluasi: masalah, tindakan perbaikan, penanggung jawab,
 * tenggat, dan status (direncanakan → berjalan → selesai).
 */
#[Fillable(['sim_workspace_id', 'action_number', 'sim_program_evaluation_id', 'sim_region_id', 'problem', 'action', 'pic_employee_id', 'due_on', 'status', 'status_note', 'done_on', 'created_by', 'creator_sim_role'])]
class SimFollowUpAction extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'done_on' => 'date',
            'status' => FollowUpStatus::class,
        ];
    }

    /** Tenggat sudah lewat tetapi belum selesai. */
    public function isOverdue(): bool
    {
        return $this->status !== FollowUpStatus::Done && $this->due_on->lt(now()->startOfDay());
    }

    /**
     * @return BelongsTo<SimProgramEvaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(SimProgramEvaluation::class, 'sim_program_evaluation_id');
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'pic_employee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
