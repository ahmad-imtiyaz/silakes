<?php

namespace App\Models\Simulation;

use App\Enums\Sex;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pasien fiktif. No. RM tetap seumur hidup.
 */
#[Fillable(['sim_workspace_id', 'rm_number', 'name', 'nik', 'birth_date', 'sex', 'address', 'phone', 'default_payer_id', 'jkn_number'])]
class SimPatient extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sex' => Sex::class,
        ];
    }

    /**
     * @return BelongsTo<SimPayer, $this>
     */
    public function defaultPayer(): BelongsTo
    {
        return $this->belongsTo(SimPayer::class, 'default_payer_id');
    }

    /**
     * @return HasMany<SimVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SimVisit::class);
    }

    /**
     * @return HasOne<SimRecordFile, $this>
     */
    public function recordFile(): HasOne
    {
        return $this->hasOne(SimRecordFile::class);
    }
}
