<?php

namespace App\Models\Simulation;

use App\Enums\ServiceCategory;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Jenis layanan yang bisa ditagihkan (kode layanan).
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'category', 'sim_account_id', 'sim_cost_center_id'])]
class SimServiceType extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ServiceCategory::class,
        ];
    }

    /**
     * @return HasMany<SimTariff, $this>
     */
    public function tariffs(): HasMany
    {
        return $this->hasMany(SimTariff::class);
    }

    /**
     * Akun pendapatan layanan ini (U-05B).
     *
     * @return BelongsTo<SimAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SimAccount::class, 'sim_account_id')->withTrashed();
    }

    /**
     * Pusat biaya yang menghasilkan layanan ini (U-05B).
     *
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }
}
