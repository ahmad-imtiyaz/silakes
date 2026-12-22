<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Penghitung nomor per workspace. Dipakai lewat App\Simulation\SimNumberGenerator, bukan langsung.
 */
#[Fillable(['sim_workspace_id', 'key', 'last_value'])]
class SimNumberSequence extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_value' => 'integer',
        ];
    }
}
