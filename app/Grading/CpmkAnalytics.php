<?php

namespace App\Grading;

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Rata-rata nilai per CPMK (rancangan 17 bagian C, deck hal. 7 & 13).
 *
 * Rata-rata CPMK = rata-rata semua pasangan (mahasiswa, sesi) yang dinilai, di mana skenario sesi itu
 * menautkan CPMK tersebut (Keputusan 3: per skenario). Batas capaian sengaja tidak dibuat.
 */
final class CpmkAnalytics
{
    /**
     * @param  Collection<int, Cpmk>  $cpmks  CPMK yang ditampilkan (biasanya CPMK mata kuliah)
     * @param  Collection<int, PracticumSession>  $sessions  sesi dalam cakupan (untuk "sesi terkait")
     * @return list<array{cpmk: Cpmk, sessions: int, students: int, entries: int, average: ?float}>
     */
    public static function rows(Collection $cpmks, Collection $sessions, GradedScores $scores): array
    {
        $sessions = (new EloquentCollection($sessions->all()))->loadMissing('scenario.cpmks:id');

        return $cpmks->sortBy('code', SORT_NATURAL)->values()->map(function (Cpmk $cpmk) use ($sessions, $scores) {
            $linked = $scores->forCpmk($cpmk->id);

            return [
                'cpmk' => $cpmk,
                'sessions' => $sessions->filter(fn (PracticumSession $s) => $s->scenario->cpmks->contains('id', $cpmk->id))->count(),
                'students' => $linked->studentCount(),
                'entries' => $linked->count(),
                'average' => $linked->average(),
            ];
        })->all();
    }

    /**
     * Kartu beranda dosen: kelas miliknya di semester aktif (atau semua kelasnya bila belum ada semester
     * aktif), dikelompokkan per mata kuliah.
     *
     * @return list<array{course: Course, classes: Collection<int, PracticumClass>, graded: int, rows: list<array{cpmk: Cpmk, sessions: int, students: int, entries: int, average: ?float}>}>
     */
    public static function forLecturer(User $lecturer, ?AcademicTerm $term = null): array
    {
        $term ??= AcademicTerm::query()->active()->first();

        $classes = PracticumClass::query()
            ->where('lecturer_id', $lecturer->id)
            ->when($term, fn ($q) => $q->where('academic_term_id', $term->id))
            ->with(['course.cpmks', 'sessions.scenario.cpmks:id', 'sessions.practicumClass.students:id'])
            ->orderBy('name')
            ->get();

        $sessions = $classes->flatMap->sessions->values();
        $scores = GradedScores::forSessions($sessions);

        return $classes->groupBy('course_id')->map(function (Collection $group) use ($scores) {
            /** @var Course $course */
            $course = $group->first()->course;
            $classIds = $group->modelKeys();
            $inCourse = $scores->where(fn (array $e) => in_array($e['class_id'], $classIds, true));

            return [
                'course' => $course,
                'classes' => $group->values(),
                'graded' => $inCourse->count(),
                'rows' => self::rows($course->cpmks, $group->flatMap->sessions->values(), $inCourse),
            ];
        })->sortBy(fn (array $item) => $item['course']->code)->values()->all();
    }
}
