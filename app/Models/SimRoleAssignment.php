<?php

namespace App\Models;

use App\Enums\SimRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembagian peran simulasi di workspace.
 */
#[Fillable(['sim_workspace_id', 'user_id', 'sim_role'])]
class SimRoleAssignment extends Model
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
     * @return BelongsTo<SimWorkspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SimWorkspace::class, 'sim_workspace_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
