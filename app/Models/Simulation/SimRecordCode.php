<?php

namespace App\Models\Simulation;

use App\Enums\CodeKind;
use App\Enums\VerificationStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\ReferenceCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kode diagnosis/tindakan latihan pada RME.
 */
#[Fillable(['sim_workspace_id', 'sim_medical_record_id', 'reference_code_id', 'kind', 'is_primary', 'coded_by', 'verification_status', 'verified_by'])]
class SimRecordCode extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CodeKind::class,
            'is_primary' => 'boolean',
            'verification_status' => VerificationStatus::class,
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
     * @return BelongsTo<ReferenceCode, $this>
     */
    public function referenceCode(): BelongsTo
    {
        return $this->belongsTo(ReferenceCode::class, 'reference_code_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function coder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
