<?php

namespace App\Models\Simulation;

use App\Enums\OrientationItemCategory;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kegiatan orientasi (umum atau unit) beserta tanda selesainya.
 */
#[Fillable(['sim_workspace_id', 'sim_orientation_id', 'position', 'category', 'title', 'description', 'done_at', 'done_by', 'doer_sim_role', 'note'])]
class SimOrientationItem extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'category' => OrientationItemCategory::class,
            'done_at' => 'datetime',
        ];
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    /**
     * @return BelongsTo<SimOrientation, $this>
     */
    public function orientation(): BelongsTo
    {
        return $this->belongsTo(SimOrientation::class, 'sim_orientation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function doer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
