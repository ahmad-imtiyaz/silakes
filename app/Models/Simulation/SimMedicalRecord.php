<?php

namespace App\Models\Simulation;

use App\Enums\MedicalRecordStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * RME per kunjungan. Setelah final hanya bisa dikoreksi lewat adendum.
 */
#[Fillable(['sim_workspace_id', 'sim_visit_id', 'form', 'status', 'version', 'verified_by', 'verified_at', 'finalized_by', 'finalized_at'])]
class SimMedicalRecord extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form' => 'array',
            'status' => MedicalRecordStatus::class,
            'version' => 'integer',
            'verified_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /**
     * @return HasMany<SimRecordAddendum, $this>
     */
    public function addenda(): HasMany
    {
        return $this->hasMany(SimRecordAddendum::class);
    }

    /**
     * @return HasMany<SimRecordAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(SimRecordAttachment::class, 'sim_medical_record_id');
    }

    /**
     * @return HasMany<SimRecordCode, $this>
     */
    public function codes(): HasMany
    {
        return $this->hasMany(SimRecordCode::class);
    }

    /**
     * @return HasMany<SimCompletenessCheck, $this>
     */
    public function completenessChecks(): HasMany
    {
        return $this->hasMany(SimCompletenessCheck::class);
    }

    /**
     * @return HasMany<SimRecordAccessLog, $this>
     */
    public function accessLogs(): HasMany
    {
        return $this->hasMany(SimRecordAccessLog::class);
    }

    /**
     * @return HasMany<SimReleaseRequest, $this>
     */
    public function releaseRequests(): HasMany
    {
        return $this->hasMany(SimReleaseRequest::class);
    }

    /**
     * Hasil cek kelengkapan terakhir.
     *
     * @return HasOne<SimCompletenessCheck, $this>
     */
    public function latestCheck(): HasOne
    {
        return $this->hasOne(SimCompletenessCheck::class)->latestOfMany();
    }

    /**
     * Teks isian formulir (kosong bila belum diisi).
     */
    public function field(string $key): string|bool|null
    {
        return ($this->form ?? [])[$key] ?? null;
    }
}
