<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peserta fiktif satu kegiatan program: sasaran ber-pengenal (atau nama saja bila belum terdaftar),
 * dilayani atau tidak, hasil, rujukan, tindak lanjut, dan kunjungan poli asalnya bila ada.
 */
#[Fillable(['sim_workspace_id', 'sim_program_activity_id', 'sim_program_target_id', 'participant_name', 'served', 'result_note', 'referred', 'referral_destination', 'follow_up', 'sim_visit_id'])]
class SimActivityParticipant extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'served' => 'boolean',
            'referred' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimProgramActivity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(SimProgramActivity::class, 'sim_program_activity_id');
    }

    /**
     * @return BelongsTo<SimProgramTarget, $this>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(SimProgramTarget::class, 'sim_program_target_id');
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /** Nama yang ditampilkan: nama sasaran terdaftar, atau nama yang diketik. */
    public function displayName(): string
    {
        return $this->target->name ?? $this->participant_name ?? '-';
    }
}
