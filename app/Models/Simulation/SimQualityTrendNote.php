<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan analisis tren / evaluasi satu indikator mutu untuk satu periode (ditulis Tim Mutu).
 */
#[Fillable(['sim_workspace_id', 'sim_quality_indicator_id', 'period_start', 'note', 'author_id', 'author_sim_role'])]
class SimQualityTrendNote extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
        ];
    }

    /**
     * @return BelongsTo<SimQualityIndicator, $this>
     */
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(SimQualityIndicator::class, 'sim_quality_indicator_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
