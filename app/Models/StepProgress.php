<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Langkah skenario yang sudah diselesaikan.
 */
#[Table('step_progress')]
#[Fillable(['sim_workspace_id', 'scenario_step_id', 'done_at', 'done_by'])]
class StepProgress extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'done_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimWorkspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SimWorkspace::class, 'sim_workspace_id');
    }

    /**
     * @return BelongsTo<ScenarioStep, $this>
     */
    public function step(): BelongsTo
    {
        return $this->belongsTo(ScenarioStep::class, 'scenario_step_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
