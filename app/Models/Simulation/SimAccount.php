<?php

namespace App\Models\Simulation;

use App\Enums\AccountType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Akun U-05B (dokumen Bu Arum: "Catat kode akun ..."). Hanya untuk mengelompokkan angka
 * pendapatan, belanja, kas, piutang, dan utang; bukan jurnal berpasangan.
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'type', 'is_active'])]
class SimAccount extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'is_active' => 'boolean',
        ];
    }

    public function label(): string
    {
        return "{$this->code} {$this->name}";
    }

    /**
     * @return HasMany<SimServiceType, $this>
     */
    public function serviceTypes(): HasMany
    {
        return $this->hasMany(SimServiceType::class);
    }

    /**
     * @return HasMany<SimItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SimItem::class);
    }

    /**
     * @return HasMany<SimBudgetLine, $this>
     */
    public function budgetLines(): HasMany
    {
        return $this->hasMany(SimBudgetLine::class);
    }
}
