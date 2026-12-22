<?php

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\Scenario;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Membuat satu workspace simulasi minimal beserta rantai datanya
 * (dosen, mata kuliah, semester, kelas, skenario, sesi) untuk keperluan test.
 */
function createWorkspace(string $label = 'A'): SimWorkspace
{
    $lecturer = User::factory()->create();
    $course = Course::query()->firstOrCreate(['code' => 'TST-001'], ['name' => 'Mata Kuliah Uji', 'credits' => 2]);
    $term = AcademicTerm::query()->firstOrCreate(['name' => 'Semester Uji'], ['starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
    $class = PracticumClass::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'lecturer_id' => $lecturer->id, 'name' => 'Kelas '.$label]);
    $scenario = Scenario::query()->create(['owner_id' => $lecturer->id, 'course_id' => $course->id, 'title' => 'Skenario '.$label]);
    $session = PracticumSession::query()->create([
        'scenario_id' => $scenario->id,
        'practicum_class_id' => $class->id,
        'starts_at' => now(),
        'ends_at' => now()->addHours(2),
    ]);
    $group = PracticumGroup::query()->create(['practicum_class_id' => $class->id, 'name' => 'Kelompok '.$label]);

    return SimWorkspace::query()->create([
        'practicum_session_id' => $session->id,
        'owner_type' => 'group',
        'owner_id' => $group->id,
        'seeded_at' => now(),
    ]);
}

/**
 * Menjalankan kode di dalam workspace tertentu (WorkspaceScope aktif).
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inWorkspace(SimWorkspace $workspace, Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->run($workspace, $callback);
}
