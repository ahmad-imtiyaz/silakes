<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan observasi dosen selama sesi praktikum (per kelompok atau seluruh kelas). Tidak terlihat mahasiswa.
 */
#[Fillable(['practicum_session_id', 'sim_workspace_id', 'author_id', 'note'])]
class SessionObservation extends Model
{
    /**
     * @return BelongsTo<PracticumSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(PracticumSession::class, 'practicum_session_id');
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
