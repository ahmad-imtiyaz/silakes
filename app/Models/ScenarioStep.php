<?php

namespace App\Models;

use App\Enums\SimRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Langkah kerja skenario.
 */
#[Fillable(['scenario_id', 'position', 'instruction', 'required_sim_role', 'auto_check_key'])]
class ScenarioStep extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'required_sim_role' => SimRole::class,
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
