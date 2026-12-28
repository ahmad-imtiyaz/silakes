<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Berita rekonsiliasi final (REK-): salinan ringkasan dan temuan R-1 sampai R-6 pada saat
 * difinalisasi. Tidak berubah lagi walaupun data sesudahnya dikoreksi.
 */
#[Fillable(['sim_workspace_id', 'reconciliation_number', 'period_start', 'period_end', 'summary', 'findings', 'notes', 'prepared_by', 'preparer_sim_role', 'finalized_at'])]
class SimReconciliation extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'summary' => 'array',
            'findings' => 'array',
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }
}
