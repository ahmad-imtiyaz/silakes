<?php

namespace App\Actions\Practicum;

use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumSession;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Membatalkan sesi yang masih direncanakan (belum ada ruang simulasi yang disiapkan).
 */
class CancelPracticumSession
{
    public function handle(PracticumSession $session, User $by): void
    {
        Gate::forUser($by)->authorize('manage', $session);

        if ($session->status !== SessionStatus::Planned) {
            throw new BusinessRuleException('Sesi yang sudah disiapkan tidak bisa dibatalkan.');
        }

        $session->loadMissing(['scenario', 'practicumClass.course']);

        activity('app')->event('session_cancelled')->causedBy($by)->performedOn($session->scenario)
            ->withProperties(['class' => $session->practicumClass->name, 'starts_at' => $session->starts_at->toDateTimeString()])
            ->log("Sesi {$session->practicumClass->course->code} {$session->practicumClass->name} {$session->starts_at->translatedFormat('d M Y H:i')} dibatalkan");

        $session->delete();
    }
}
