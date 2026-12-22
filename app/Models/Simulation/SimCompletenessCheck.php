<?php

namespace App\Models\Simulation;

use App\Enums\SimRole;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Assembling dan cek kelengkapan RME.
 */
#[Fillable(['sim_workspace_id', 'sim_medical_record_id', 'checklist', 'is_complete', 'returned_to_sim_role', 'notes', 'checked_by', 'checked_at'])]
class SimCompletenessCheck extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'is_complete' => 'boolean',
            'returned_to_sim_role' => SimRole::class,
            'checked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimMedicalRecord, $this>
     */
    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(SimMedicalRecord::class, 'sim_medical_record_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
