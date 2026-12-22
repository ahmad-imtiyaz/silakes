<?php

namespace App\Models;

use App\Enums\SimRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peran simulasi yang dibutuhkan skenario.
 */
#[Fillable(['scenario_id', 'sim_role', 'notes'])]
class ScenarioRoleTemplate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sim_role' => SimRole::class,
        ];
    }

    /**
     * @return BelongsTo<Scenario, $this>
     */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class, 'scenario_id');
    }
}
