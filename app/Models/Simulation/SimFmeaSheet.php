<?php

namespace App\Models\Simulation;

use App\Enums\FmeaStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembar FMEA (FMEA-) satu proses: langkah proses, mode kegagalan dengan skor S/O/D, RPN, dan prioritas mitigasi.
 */
#[Fillable(['sim_workspace_id', 'fmea_number', 'process', 'scope', 'team', 'steps', 'change_effective_on', 'case_key', 'status', 'created_by', 'creator_sim_role', 'finalized_by', 'finalized_at'])]
class SimFmeaSheet extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'change_effective_on' => 'date',
            'status' => FmeaStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SimFmeaMode, $this>
     */
    public function modes(): HasMany
    {
        return $this->hasMany(SimFmeaMode::class, 'sim_fmea_sheet_id')->orderBy('position');
    }
}
