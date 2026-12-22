<?php

namespace App\Models\Simulation;

use App\Enums\PayerType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Penjamin tiruan: umum, JKN, asuransi.
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'type'])]
class SimPayer extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PayerType::class,
        ];
    }

    /**
     * @return HasMany<SimTariff, $this>
     */
    public function tariffs(): HasMany
    {
        return $this->hasMany(SimTariff::class);
    }
}
