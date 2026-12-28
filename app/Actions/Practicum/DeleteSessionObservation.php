<?php

namespace App\Actions\Practicum;

use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\SessionObservation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus catatan observasi: hanya penulisnya dan sebelum sesi dinilai.
 */
class DeleteSessionObservation
{
    public function handle(SessionObservation $observation, User $by): void
    {
        Gate::forUser($by)->authorize('manage', $observation->session);

        if ($observation->author_id !== $by->id) {
            throw new BusinessRuleException('Catatan observasi hanya bisa dihapus oleh penulisnya.');
        }

        if ($observation->session->status === SessionStatus::Evaluated) {
            throw new BusinessRuleException('Sesi sudah dinilai; catatan observasi tidak bisa dihapus lagi.');
        }

        $observation->delete();
    }
}
