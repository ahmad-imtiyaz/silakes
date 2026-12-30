<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat satu tindak lanjut perbaikan: dibuat, bukti dicatat, dinilai tidak efektif (tenggat baru), atau ditutup efektif.
 */
#[Fillable(['sim_workspace_id', 'sim_quality_action_id', 'event', 'note', 'previous_due_on', 'new_due_on', 'user_id', 'sim_role', 'occurred_at'])]
class SimQualityActionEvent extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_due_on' => 'date',
            'new_due_on' => 'date',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimQualityAction, $this>
     */
    public function action(): BelongsTo
    {
        return $this->belongsTo(SimQualityAction::class, 'sim_quality_action_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
