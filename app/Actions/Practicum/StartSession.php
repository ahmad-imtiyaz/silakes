<?php

namespace App\Actions\Practicum;

use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumSession;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Membuka sesi (ready → running) dan menerbitkan kode presensi.
 */
class StartSession
{
    /**
     * Tanpa huruf/angka yang mudah tertukar (O/0, I/1/L).
     */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function handle(PracticumSession $session, User $by): PracticumSession
    {
        Gate::forUser($by)->authorize('manage', $session);

        match ($session->status) {
            SessionStatus::Ready => null,
            SessionStatus::Planned => throw new BusinessRuleException('Siapkan sesi terlebih dahulu sebelum dibuka.'),
            SessionStatus::Running => throw new BusinessRuleException('Sesi ini sudah berjalan.'),
            default => throw new BusinessRuleException('Sesi yang sudah ditutup tidak bisa dibuka lagi.'),
        };

        $session->update([
            'status' => SessionStatus::Running,
            'attendance_code' => $this->code(),
        ]);

        activity('app')->event('session_started')->causedBy($by)->performedOn($session)->log('Sesi praktikum dibuka');

        return $session;
    }

    private function code(): string
    {
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }

        return $code;
    }
}
