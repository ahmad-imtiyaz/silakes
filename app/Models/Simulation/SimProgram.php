<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Profil program Puskesmas (U-06): masalah prioritas, klaster, kelompok sasaran, wilayah, jenis
 * kegiatan, dan penanggung jawab. Indikatornya ada di SimProgramIndicator (kamus indikator).
 *
 * @property list<int>|null $region_ids
 * @property list<array{code: string, name: string}> $activity_kinds
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'cluster', 'priority_problem', 'target_group', 'region_ids', 'activity_kinds', 'pic_employee_id', 'is_active'])]
class SimProgram extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'region_ids' => 'array',
            'activity_kinds' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'pic_employee_id');
    }

    /**
     * @return HasMany<SimProgramIndicator, $this>
     */
    public function indicators(): HasMany
    {
        return $this->hasMany(SimProgramIndicator::class);
    }

    /**
     * @return HasMany<SimActivityPlan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(SimActivityPlan::class);
    }

    /**
     * @return HasMany<SimProgramActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(SimProgramActivity::class);
    }

    /** Nama jenis kegiatan dari kodenya (kode tak dikenal ditampilkan apa adanya). */
    public function activityKindName(string $code): string
    {
        foreach ($this->activity_kinds as $kind) {
            if ($kind['code'] === $code) {
                return $kind['name'];
            }
        }

        return $code;
    }

    /**
     * Desa cakupan program: kosong = semua desa wilayah kerja.
     *
     * @return list<int>
     */
    public function regionIds(): array
    {
        return array_map('intval', $this->region_ids ?? []);
    }
}
