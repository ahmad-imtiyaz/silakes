<?php

namespace App\Models\Simulation;

use App\Enums\Sex;
use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu orang sasaran program (register sasaran) dengan pengenal SAS-. Pengenal inilah yang membedakan
 * jumlah orang yang dilayani dari jumlah kunjungan (dokumen Bu Arum U-06). Desa = domisili sasaran.
 */
#[Fillable(['sim_workspace_id', 'target_number', 'target_group', 'name', 'sex', 'birth_date', 'guardian_name', 'address', 'sim_region_id', 'sim_network_unit_id', 'sim_patient_id', 'registered_on', 'is_active', 'duplicate_of_id', 'inactive_reason', 'recorded_by'])]
class SimProgramTarget extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'birth_date' => 'date',
            'registered_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<SimProgramTarget>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return BelongsTo<SimRegion, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(SimRegion::class, 'sim_region_id');
    }

    /**
     * @return BelongsTo<SimNetworkUnit, $this>
     */
    public function networkUnit(): BelongsTo
    {
        return $this->belongsTo(SimNetworkUnit::class, 'sim_network_unit_id');
    }

    /**
     * @return BelongsTo<SimPatient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(SimPatient::class, 'sim_patient_id');
    }

    /**
     * @return BelongsTo<SimProgramTarget, $this>
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(SimProgramTarget::class, 'duplicate_of_id');
    }

    /**
     * @return HasMany<SimActivityParticipant, $this>
     */
    public function participations(): HasMany
    {
        return $this->hasMany(SimActivityParticipant::class);
    }

    /** Umur pada tanggal tertentu: bulan untuk balita (< 5 tahun), tahun untuk lainnya. */
    public function ageLabel(?CarbonInterface $at = null): string
    {
        if ($this->birth_date === null) {
            return '–';
        }

        $months = (int) $this->birth_date->diffInMonths($at ?? now());

        return $months < 60 ? $months.' bulan' : intdiv($months, 12).' tahun';
    }
}
