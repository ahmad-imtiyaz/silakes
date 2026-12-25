<?php

namespace App\Actions\Academic;

use App\Exceptions\BusinessRuleException;
use App\Models\Course;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus mata kuliah yang belum dipakai kelas atau skenario.
 */
class DeleteCourse
{
    public function handle(Course $course, User $by): void
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $classes = $course->practicumClasses()->withTrashed()->count();
        $scenarios = Scenario::withTrashed()->where('course_id', $course->id)->count();

        if ($classes > 0 || $scenarios > 0) {
            throw new BusinessRuleException("{$course->code} sudah dipakai {$classes} kelas dan {$scenarios} skenario, jadi tidak bisa dihapus.");
        }

        activity('app')->event('course_deleted')->causedBy($by)->performedOn($course)->log("Mata kuliah dihapus: {$course->code} {$course->name}");

        $course->delete();
    }
}
