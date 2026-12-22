<?php

namespace App\Models;

use App\Models\Scopes\WorkspaceScope;
use App\Models\Simulation\SimFacility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Sandbox: salinan data simulasi milik satu kelompok/mahasiswa pada satu sesi.
 */
#[Fillable(['practicum_session_id', 'owner_type', 'owner_id', 'seeded_at', 'reset_count'])]
class SimWorkspace extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seeded_at' => 'datetime',
            'reset_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PracticumSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(PracticumSession::class, 'practicum_session_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<SimRoleAssignment, $this>
     */
    public function roleAssignments(): HasMany
    {
        return $this->hasMany(SimRoleAssignment::class);
    }

    /**
     * @return HasMany<SimWorkspaceArchive, $this>
     */
    public function archives(): HasMany
    {
        return $this->hasMany(SimWorkspaceArchive::class);
    }

    /**
     * @return HasOne<Submission, $this>
     */
    public function submission(): HasOne
    {
        return $this->hasOne(Submission::class);
    }

    /**
     * @return HasMany<StepProgress, $this>
     */
    public function stepProgress(): HasMany
    {
        return $this->hasMany(StepProgress::class);
    }

    /**
     * @return HasMany<SimFacility, $this>
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(SimFacility::class)->withoutGlobalScope(WorkspaceScope::class);
    }
}
