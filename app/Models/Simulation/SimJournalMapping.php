<?php

namespace App\Models\Simulation;

use App\Enums\JournalAccountKey;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pemetaan satu kunci akun jurnal (kas, bank, piutang, ...) ke akun workspace (rancangan 20 bagian A).
 */
#[Fillable(['sim_workspace_id', 'key', 'sim_account_id'])]
class SimJournalMapping extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['key' => JournalAccountKey::class];
    }

    /**
     * @return BelongsTo<SimAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(SimAccount::class, 'sim_account_id')->withTrashed();
    }
}
