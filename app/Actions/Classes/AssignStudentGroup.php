<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Memindahkan mahasiswa ke kelompok lain (atau mengeluarkannya dari kelompok). Satu mahasiswa
 * hanya berada di satu kelompok per kelas. Sesi yang sudah disiapkan tetap memakai susunan lama.
 */
class AssignStudentGroup
{
    public function handle(PracticumClass $class, User $student, ?PracticumGroup $group, User $by): void
    {
        Gate::forUser($by)->authorize('manage', $class);

        if (! $class->students()->whereKey($student->id)->exists()) {
            throw new BusinessRuleException("{$student->name} belum terdaftar di kelas ini.");
        }

        if ($group !== null && $group->practicum_class_id !== $class->id) {
            throw new BusinessRuleException('Kelompok tujuan bukan bagian dari kelas ini.');
        }

        DB::transaction(function () use ($class, $student, $group, $by) {
            $student->practicumGroups()->detach($class->groups()->pluck('id'));

            if ($group !== null) {
                $group->members()->attach($student->id);
            }

            activity('app')->event('group_member_moved')->causedBy($by)->performedOn($class)
                ->withProperties(['user_id' => $student->id, 'group_id' => $group?->id])
                ->log($group !== null ? "{$student->name} masuk {$group->name}" : "{$student->name} dikeluarkan dari kelompok");
        });
    }
}
