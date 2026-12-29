<?php

namespace App\Models\Simulation;

use App\Enums\AccountType;
use App\Enums\BalanceSide;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Akun U-05B (dokumen Bu Arum: "Catat kode akun ..."). Tahap 2: mengelompokkan angka pendapatan, belanja,
 * kas, piutang, dan utang. Tahap 3 (rancangan 20): akun yang sama dipakai jurnal berpasangan & buku besar,
 * dengan saldo normal dari jenis akun kecuali ditimpa (akun lawan seperti akumulasi penyusutan).
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'type', 'normal_balance', 'is_active'])]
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
            'normal_balance' => BalanceSide::class,
            'is_active' => 'boolean',
        ];
    }

    public function label(): string
    {
        return "{$this->code} {$this->name}";
    }

    /** Sisi saldo normal: ditimpa kolom normal_balance, selain itu bawaan jenis akun. */
    public function normalSide(): BalanceSide
    {
        return $this->normal_balance ?? $this->type->normalBalance();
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
