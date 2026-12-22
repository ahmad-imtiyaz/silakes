<?php

namespace App\Models\Simulation;

use App\Enums\RecordAccessAction;
use App\Enums\SimRole;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log akses RME, termasuk percobaan yang ditolak.
 * sim_role berisi slug SimRole, atau "supervisor" untuk dosen pengampu (mode pantau).
 */
#[Fillable(['sim_workspace_id', 'sim_medical_record_id', 'user_id', 'sim_role', 'action', 'was_allowed', 'accessed_at'])]
class SimRecordAccessLog extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => RecordAccessAction::class,
            'was_allowed' => 'boolean',
            'accessed_at' => 'datetime',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nama peran yang dipakai saat mengakses (dosen pengampu ditandai terpisah).
     */
    public function roleLabel(): string
    {
        return match ($this->sim_role) {
            'supervisor' => 'Dosen pengampu',
            default => SimRole::tryFrom($this->sim_role)?->label() ?? 'Tanpa peran',
        };
    }
}
