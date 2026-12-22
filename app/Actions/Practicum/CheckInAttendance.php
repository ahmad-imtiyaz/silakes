<?php

namespace App\Actions\Practicum;

use App\Enums\AttendanceMethod;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\PracticumSession;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Presensi mahasiswa dengan kode yang ditampilkan dosen di kelas.
 */
class CheckInAttendance
{
    private const MAX_ATTEMPTS = 5;

    public function handle(PracticumSession $session, User $student, string $code): Attendance
    {
        if ($session->status !== SessionStatus::Running) {
            throw new BusinessRuleException('Presensi untuk sesi ini belum dibuka atau sudah ditutup.');
        }

        if (! $session->practicumClass->students()->whereKey($student->id)->exists()) {
            throw new BusinessRuleException('Anda tidak terdaftar di kelas sesi ini.');
        }

        $existing = $session->attendances()->where('user_id', $student->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $key = "attendance:{$session->id}:{$student->id}";
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new BusinessRuleException('Terlalu banyak percobaan kode yang salah. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.');
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', $code) ?? '');

        if ($session->attendance_code === null || ! hash_equals($session->attendance_code, $normalized)) {
            RateLimiter::hit($key, 60);

            throw new BusinessRuleException('Kode presensi salah. Periksa kembali kode dari dosen.');
        }

        RateLimiter::clear($key);

        return $session->attendances()->create([
            'user_id' => $student->id,
            'checked_in_at' => now(),
            'method' => AttendanceMethod::Code,
        ]);
    }
}
