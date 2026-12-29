<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penetapan penyusutan aset satu bulan (PSY-tahun-bulan, Tahap 3): ditetapkan Bagian Keuangan untuk bulan
 * yang sudah lewat, satu kali per bulan. Barisnya dibekukan dan menjadi bahan lembar biaya U-05B
 * (dan jurnal di Langkah 24).
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'run_number', 'period', 'total', 'asset_count', 'posted_at', 'posted_by', 'poster_sim_role'])]
class SimDepreciationRun extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'total' => 'decimal:2',
            'asset_count' => 'integer',
            'posted_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SimAssetDepreciation, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimAssetDepreciation::class, 'sim_depreciation_run_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
