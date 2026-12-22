<?php

namespace App\Support;

use App\Models\PracticumSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kueri sesi praktikum yang sering dipakai di beranda dan daftar.
 */
final class PracticumSessions
{
    /**
     * Sesi di kelas yang diikuti mahasiswa.
     *
     * @return Builder<PracticumSession>
     */
    public static function forStudent(User $student): Builder
    {
        return PracticumSession::query()
            ->whereHas('practicumClass.students', fn (Builder $q) => $q->whereKey($student->id))
            ->with(['scenario', 'practicumClass.course', 'room']);
    }

    /**
     * Sesi di kelas yang diampu dosen.
     *
     * @return Builder<PracticumSession>
     */
    public static function forLecturer(User $lecturer): Builder
    {
        return PracticumSession::query()
            ->whereHas('practicumClass', fn (Builder $q) => $q->where('lecturer_id', $lecturer->id))
            ->with(['scenario', 'practicumClass.course', 'room'])
            ->withCount(['workspaces', 'attendances']);
    }
}
