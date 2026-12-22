<?php

namespace App\Models\Simulation;

use App\Enums\ReleaseRequestStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan salinan RME (harus disetujui).
 */
#[Fillable(['sim_workspace_id', 'sim_medical_record_id', 'requester_name', 'purpose', 'status', 'approved_by', 'released_at'])]
class SimReleaseRequest extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReleaseRequestStatus::class,
            'released_at' => 'datetime',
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
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
