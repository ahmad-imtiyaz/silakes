<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Scenarios\PublishScenario;
use App\Actions\Scenarios\SaveScenarioBriefing;
use App\Actions\Scenarios\SaveScenarioDataset;
use App\Actions\Scenarios\SaveScenarioIdentity;
use App\Actions\Scenarios\SaveScenarioRubric;
use App\Actions\Scenarios\SaveScenarioSteps;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Actions\Simulation\Registration\StartService;
use App\Enums\ScenarioMode;
use App\Enums\ScenarioStatus;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Models\AcademicTerm;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\SimDataset;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\Submission;
use App\Models\Unit;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Datasets\PuskesmasSukamajuDataset;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\SimWorkspaceSeeder;
use Database\Seeders\SimDatasetSeeder;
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

/**
 * Paket data RSU Sehat Bersama (dibuat bila belum ada).
 */
function rsuDataset(): SimDataset
{
    if (! SimDataset::query()->where('name', RsuSehatBersamaDataset::NAME)->exists()) {
        app(SimDatasetSeeder::class)->run();
    }

    return SimDataset::query()->where('name', RsuSehatBersamaDataset::NAME)->firstOrFail();
}

/**
 * Paket "Data Sebulan" (paket dasar + riwayat 30 hari untuk latihan U-03).
 */
function monthDataset(): SimDataset
{
    if (! SimDataset::query()->where('name', RsuSehatBersamaDataset::MONTH_NAME)->exists()) {
        app(SimDatasetSeeder::class)->run();
    }

    return SimDataset::query()->where('name', RsuSehatBersamaDataset::MONTH_NAME)->firstOrFail();
}

/**
 * Workspace yang sudah diisi paket "Data Sebulan".
 */
function monthWorkspace(string $label = 'A'): SimWorkspace
{
    $workspace = createWorkspace($label);
    $workspace->session->scenario->update(['sim_dataset_id' => monthDataset()->id]);
    app(SimWorkspaceSeeder::class)->seed($workspace, monthDataset());

    return $workspace->refresh();
}

/**
 * Workspace yang sudah diisi paket data RSU Sehat Bersama.
 */
function seededWorkspace(string $label = 'A'): SimWorkspace
{
    $workspace = createWorkspace($label);
    $workspace->session->scenario->update(['sim_dataset_id' => rsuDataset()->id]);
    app(SimWorkspaceSeeder::class)->seed($workspace, rsuDataset());

    return $workspace->refresh();
}

/**
 * Paket data Puskesmas Sukamaju (U-06, dibuat bila belum ada).
 */
function puskesmasDataset(): SimDataset
{
    if (! SimDataset::query()->where('name', PuskesmasSukamajuDataset::NAME)->exists()) {
        app(SimDatasetSeeder::class)->run();
    }

    return SimDataset::query()->where('name', PuskesmasSukamajuDataset::NAME)->firstOrFail();
}

/**
 * Workspace ruang Puskesmas yang sudah diisi paket Puskesmas Sukamaju.
 */
function puskesmasWorkspace(string $label = 'A'): SimWorkspace
{
    $workspace = createWorkspace($label);
    $workspace->session->scenario->update(['sim_dataset_id' => puskesmasDataset()->id, 'facility_type' => 'puskesmas']);
    app(SimWorkspaceSeeder::class)->seed($workspace, puskesmasDataset());

    return $workspace->refresh();
}

/**
 * Sesi praktikum lengkap: dosen, kelas berisi mahasiswa, kelompok, skenario terbit dengan paket data.
 *
 * @param  list<SimRole>  $roles
 */
function createPracticumSession(
    ScenarioMode $mode = ScenarioMode::Group,
    int $studentCount = 6,
    int $groupSize = 3,
    array $roles = [SimRole::FrontDesk, SimRole::MedicalRecords, SimRole::Cashier],
): PracticumSession {
    $lecturer = User::factory()->dosen()->create();
    $course = Course::query()->firstOrCreate(['code' => 'TST-001'], ['name' => 'Mata Kuliah Uji', 'credits' => 2]);
    $term = AcademicTerm::query()->firstOrCreate(['name' => 'Semester Uji'], ['starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
    $class = PracticumClass::query()->create(['course_id' => $course->id, 'academic_term_id' => $term->id, 'lecturer_id' => $lecturer->id, 'name' => 'Kelas Uji']);

    $students = User::factory()->mahasiswa()->count($studentCount)->create();
    $class->students()->sync($students->pluck('id'));

    foreach ($students->chunk($groupSize)->values() as $index => $chunk) {
        PracticumGroup::query()->create(['practicum_class_id' => $class->id, 'name' => 'Kelompok '.($index + 1)])
            ->members()->sync($chunk->pluck('id'));
    }

    $scenario = Scenario::query()->create([
        'owner_id' => $lecturer->id,
        'course_id' => $course->id,
        'sim_dataset_id' => rsuDataset()->id,
        'title' => 'Skenario Uji',
        'mode' => $mode,
        'status' => ScenarioStatus::Published,
    ]);

    foreach ($roles as $role) {
        $scenario->roleTemplates()->create(['sim_role' => $role]);
    }

    return PracticumSession::query()->create([
        'scenario_id' => $scenario->id,
        'practicum_class_id' => $class->id,
        'starts_at' => now(),
        'ends_at' => now()->addHours(2),
    ]);
}

/**
 * Menjalankan kode di workspace sebagai peran simulasi tertentu ("Bertugas sebagai").
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function asSimRole(SimWorkspace $workspace, SimRole $role, Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->run($workspace, $callback, $role);
}

/*
 * Pencari data induk simulasi berdasarkan kode (dipakai di dalam workspace aktif).
 */
function simUnit(string $code): SimServiceUnit
{
    return SimServiceUnit::query()->where('code', $code)->firstOrFail();
}

function simPayer(string $code): SimPayer
{
    return SimPayer::query()->where('code', $code)->firstOrFail();
}

function simPatient(string $rm): SimPatient
{
    return SimPatient::query()->where('rm_number', $rm)->firstOrFail();
}

function simServiceType(string $code): SimServiceType
{
    return SimServiceType::query()->where('code', $code)->firstOrFail();
}

/**
 * Petugas loket mendaftarkan pasien lalu pasien mulai dilayani.
 */
function registerAndStart(SimWorkspace $workspace, string $rm, string $unit = 'POLI-UMUM', string $payer = 'UMUM'): SimVisit
{
    return asSimRole($workspace, SimRole::FrontDesk, function () use ($rm, $unit, $payer) {
        $visit = app(RegisterVisit::class)->handle(simPatient($rm), simUnit($unit), simPayer($payer));

        return app(StartService::class)->handle($visit);
    });
}

/**
 * Rubrik 4 kriteria (30/30/20/20, skala 1–4) seperti contoh AGENT.md §5.3.
 */
function createRubric(User $owner): Rubric
{
    $rubric = Rubric::query()->create(['owner_id' => $owner->id, 'name' => 'Rubrik Uji']);

    foreach ([['Ketepatan prosedur', 30], ['Akurasi data', 30], ['Komunikasi', 20], ['Etika', 20]] as $index => [$name, $weight]) {
        $criterion = $rubric->criteria()->create(['name' => $name, 'weight' => $weight, 'position' => $index + 1]);
        foreach (range(1, 4) as $score) {
            $criterion->levels()->create(['score' => $score, 'descriptor' => "Level {$score} {$name}"]);
        }
    }

    return $rubric;
}

/**
 * Sesi berjalan dengan rubrik dan 3 langkah praktik, siap dikerjakan lalu dinilai.
 */
function runningGradableSession(ScenarioMode $mode = ScenarioMode::Group, int $studentCount = 6, int $groupSize = 3): PracticumSession
{
    $session = createPracticumSession(mode: $mode, studentCount: $studentCount, groupSize: $groupSize);
    $lecturer = $session->practicumClass->lecturer;

    $session->scenario->update(['rubric_id' => createRubric($lecturer)->id]);
    foreach (['Daftarkan pasien', 'Lengkapi RME', 'Buat tagihan'] as $index => $instruction) {
        $session->scenario->steps()->create(['position' => $index + 1, 'instruction' => $instruction]);
    }

    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    return $session->refresh();
}

/**
 * Mata kuliah uji beserta 2 CPMK dan unit U-01 untuk test wizard skenario.
 */
function wizardCourse(string $code = 'TST-001'): Course
{
    $course = Course::query()->firstOrCreate(['code' => $code], ['name' => 'Mata Kuliah Uji', 'credits' => 2]);
    foreach (['CPMK-1' => 'Melakukan registrasi pasien', 'CPMK-2' => 'Menjelaskan alur pasien'] as $cpmk => $description) {
        $course->cpmks()->firstOrCreate(['code' => $cpmk], ['description' => $description]);
    }
    Unit::query()->firstOrCreate(['code' => 'U-01'], ['name' => 'Administrasi Pelayanan Kesehatan']);

    return $course;
}

/**
 * @return array<int, array{name: string, weight: int, levels: array<int, string>}>
 */
function rubricInput(array $weights = [30, 30, 20, 20]): array
{
    return array_map(fn (int $weight, int $index) => [
        'name' => 'Kriteria '.($index + 1),
        'weight' => $weight,
        'levels' => [1 => 'Belum memenuhi', 2 => 'Cukup', 3 => 'Baik', 4 => 'Sangat baik'],
    ], $weights, array_keys($weights));
}

/**
 * Skenario lengkap (kelima langkah wajib) lewat action wizard; opsional langsung diterbitkan.
 */
function completeScenario(User $lecturer, ?Course $course = null, bool $publish = false): Scenario
{
    $course = wizardCourse($course->code ?? 'TST-001');

    $scenario = app(SaveScenarioIdentity::class)->handle([
        'title' => 'Registrasi pasien rawat jalan peserta JKN',
        'courseId' => $course->id,
        'unitIds' => [Unit::query()->where('code', 'U-01')->value('id')],
        'cpmkIds' => $course->cpmks()->pluck('id')->all(),
        'mode' => ScenarioMode::Group->value,
        'type' => 'practicum',
        'duration' => 150,
        'objective' => 'Mahasiswa mampu mendaftarkan pasien baru dan lama.',
    ], null, $lecturer);

    app(SaveScenarioBriefing::class)->handle($scenario, "**Kasus.** Pasien datang ke Poli Umum.\n\n- Cari pasien lama dulu.", $lecturer);
    app(SaveScenarioDataset::class)->handle($scenario, rsuDataset()->id, $lecturer);
    app(SaveScenarioSteps::class)->handle($scenario, [
        ['instruction' => 'Daftarkan 3 pasien baru', 'role' => SimRole::FrontDesk->value],
        ['instruction' => 'Tulis refleksi alur pelayanan', 'role' => null],
    ], [SimRole::Cashier->value], $lecturer);
    app(SaveScenarioRubric::class)->handle($scenario, rubricInput(), $lecturer);

    if ($publish) {
        app(PublishScenario::class)->handle($scenario->refresh(), $lecturer);
    }

    return $scenario->refresh();
}

/**
 * Sesi praktikum langsung bernilai (tanpa paket data): skenario menautkan CPMK & unit yang diberikan.
 *
 * @param  list<Cpmk>  $cpmks
 * @param  list<string>  $units
 */
function analyticsSession(PracticumClass $class, array $cpmks, array $units, string $date, SessionStatus $status = SessionStatus::Closed): PracticumSession
{
    $scenario = Scenario::query()->create([
        'owner_id' => $class->lecturer_id, 'course_id' => $class->course_id,
        'title' => 'Skenario '.$date, 'status' => ScenarioStatus::Published,
    ]);
    $scenario->cpmks()->sync(array_map(fn (Cpmk $c) => $c->id, $cpmks));
    $scenario->units()->sync(array_map(fn (string $code) => Unit::query()->firstOrCreate(['code' => $code], ['name' => 'Unit '.$code])->id, $units));

    return PracticumSession::query()->create([
        'scenario_id' => $scenario->id, 'practicum_class_id' => $class->id, 'status' => $status,
        'starts_at' => $date.' 08:00', 'ends_at' => $date.' 10:00',
    ]);
}

/**
 * Ruang individu dengan hasil kerja: dinilai (nilai) atau sekadar dikumpulkan (null). Hadir = presensi.
 */
function analyticsWork(PracticumSession $session, User $student, ?float $score, bool $present = true): Submission
{
    $workspace = SimWorkspace::query()->create(['practicum_session_id' => $session->id, 'owner_type' => 'user', 'owner_id' => $student->id, 'seeded_at' => now()]);
    $workspace->memberUsers()->attach($student->id);

    if ($present) {
        Attendance::query()->create(['practicum_session_id' => $session->id, 'user_id' => $student->id, 'checked_in_at' => $session->starts_at, 'method' => 'code']);
    }

    return Submission::query()->create([
        'sim_workspace_id' => $workspace->id,
        'status' => $score === null ? SubmissionStatus::Submitted : SubmissionStatus::Graded,
        'submitted_at' => $session->starts_at,
        'final_score' => $score,
        'graded_at' => $score === null ? null : $session->ends_at,
    ]);
}
