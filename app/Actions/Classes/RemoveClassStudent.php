<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\PracticumClass;
use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengeluarkan mahasiswa dari kelas (dan dari kelompoknya). Ditolak bila ia sudah ikut sesi di kelas
 * ini, agar presensi, hasil kerja, dan nilainya tetap bisa dibuka.
 */
class RemoveClassStudent
{
    public function handle(PracticumClass $class, User $student, User $by): void
    {
        Gate::forUser($by)->authorize('manage', $class);

        if (! $class->students()->whereKey($student->id)->exists()) {
            throw new BusinessRuleException("{$student->name} tidak terdaftar di kelas ini.");
        }

        $sessionIds = $class->sessions()->pluck('id');
        $participated = SimWorkspace::query()->whereIn('practicum_session_id', $sessionIds)
            ->whereHas('memberUsers', fn ($q) => $q->whereKey($student->id))->exists()
            || Attendance::query()->whereIn('practicum_session_id', $sessionIds)->where('user_id', $student->id)->exists();

        if ($participated) {
            throw new BusinessRuleException("{$student->name} sudah ikut sesi praktikum di kelas ini, jadi tidak bisa dikeluarkan agar presensi dan nilainya tetap utuh.");
        }

        DB::transaction(function () use ($class, $student, $by) {
            $student->practicumGroups()->detach($class->groups()->pluck('id'));
            $class->students()->detach($student->id);
            $class->loadMissing('course');

            activity('app')->event('class_student_removed')->causedBy($by)->performedOn($class)
                ->withProperties(['user_id' => $student->id])
                ->log("{$student->name} dikeluarkan dari kelas {$class->course->code} {$class->name}");
        });
    }
}
