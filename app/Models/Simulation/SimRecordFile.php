<?php

namespace App\Models\Simulation;

use App\Enums\RecordFileStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Berkas rekam medis fisik (satu per pasien).
 */
#[Fillable(['sim_workspace_id', 'sim_patient_id', 'shelf_code', 'status', 'last_activity_at'])]
class SimRecordFile extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecordFileStatus::class,
            'last_activity_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimPatient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(SimPatient::class, 'sim_patient_id');
    }

    /**
     * @return HasMany<SimRecordLoan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(SimRecordLoan::class);
    }

    /**
     * Peminjaman yang belum kembali (tracer masih terpasang di rak).
     *
     * @return HasOne<SimRecordLoan, $this>
     */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(SimRecordLoan::class)->whereNull('returned_at')->latest('out_at');
    }
}
