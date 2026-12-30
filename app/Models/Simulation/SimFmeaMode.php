<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Simulation\Quality\FmeaPriority;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mode kegagalan satu langkah proses FMEA: dampak, sebab, kendali, skor S/O/D (1–10), RPN, dan skor setelah perbaikan.
 */
#[Fillable(['sim_workspace_id', 'sim_fmea_sheet_id', 'position', 'process_step', 'failure_mode', 'effect', 'cause', 'controls', 'severity', 'occurrence', 'detection', 'rpn', 'after_severity', 'after_occurrence', 'after_detection', 'after_rpn'])]
class SimFmeaMode extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'severity' => 'integer',
            'occurrence' => 'integer',
            'detection' => 'integer',
            'rpn' => 'integer',
            'after_severity' => 'integer',
            'after_occurrence' => 'integer',
            'after_detection' => 'integer',
            'after_rpn' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimFmeaSheet, $this>
     */
    public function sheet(): BelongsTo
    {
        return $this->belongsTo(SimFmeaSheet::class, 'sim_fmea_sheet_id');
    }

    /** RPN ≥ 100 atau keparahan ≥ 9: wajib punya tindakan (rancangan 21 tafsiran 10). */
    public function requiresAction(): bool
    {
        return FmeaPriority::requiresAction($this->severity, $this->rpn);
    }
}
