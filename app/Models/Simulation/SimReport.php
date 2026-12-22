<?php

namespace App\Models\Simulation;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan U-03; angka disalin ke result_snapshot saat final.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'type', 'period_start', 'period_end', 'filters', 'result_snapshot', 'status', 'generated_by', 'finalized_at'])]
class SimReport extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'filters' => 'array',
            'result_snapshot' => 'array',
            'status' => ReportStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
