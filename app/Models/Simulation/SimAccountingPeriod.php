<?php

namespace App\Models\Simulation;

use App\Enums\AccountingPeriodStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buku satu bulan (2026-11): terbuka, diajukan, atau ditutup dengan laporan keuangan final `LKB-` yang
 * dibekukan. Bulan tanpa baris dianggap terbuka. Penetapan & tutup buku dibangun di langkah 24-4.
 */
#[Fillable(['sim_workspace_id', 'period', 'status', 'statement_number', 'checks', 'statements', 'submitted_by', 'submitter_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'closed_at'])]
class SimAccountingPeriod extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AccountingPeriodStatus::class,
            'checks' => 'array',
            'statements' => 'array',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isClosed(): bool
    {
        return $this->status === AccountingPeriodStatus::Closed;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
