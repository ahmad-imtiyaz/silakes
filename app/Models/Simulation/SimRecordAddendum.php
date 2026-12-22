<?php

namespace App\Models\Simulation;

use App\Enums\SimRole;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Adendum (koreksi) RME final; menyimpan versi sebelumnya.
 */
#[Table('sim_record_addenda')]
#[Fillable(['sim_workspace_id', 'sim_medical_record_id', 'version_number', 'previous_form', 'changes', 'author_id', 'author_sim_role', 'reason'])]
class SimRecordAddendum extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'previous_form' => 'array',
            'changes' => 'array',
            'author_sim_role' => SimRole::class,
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
