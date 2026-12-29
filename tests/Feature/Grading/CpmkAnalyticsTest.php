<?php

use App\Enums\ScenarioStatus;
use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Grading\ClassGradeExporter;
use App\Grading\ClassGradeRecap;
use App\Grading\CpmkAnalytics;
use App\Grading\SemesterReport;
use App\Grading\SemesterReportExporter;
use App\Models\AcademicTerm;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\Scenario;
use App\Models\SimWorkspace;
use App\Models\Submission;
use App\Models\Unit;
use App\Models\User;

/*
 * Langkah 21-4 (rancangan 17 bagian C & D): analitik nilai per CPMK, rekap kelas, dan laporan semester.
 * Contoh uji rancangan: A 80 (CPMK-1, CPMK-2) + 70 (CPMK-2), B 90 (CPMK-1, CPMK-2)
 * → CPMK-1 = 85, CPMK-2 = 80, nilai praktikum A = 75.
 */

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

beforeEach(function () {
    $this->term = AcademicTerm::query()->create(['name' => 'Genap Uji 2026/2027', 'starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
    $this->lecturer = User::factory()->dosen()->create();
    $this->course = Course::query()->create(['code' => 'ANL-101', 'name' => 'Mata Kuliah Analitik', 'credits' => 2]);
    $this->cpmk1 = $this->course->cpmks()->create(['code' => 'CPMK-1', 'description' => 'Menjelaskan alur pendaftaran']);
    $this->cpmk2 = $this->course->cpmks()->create(['code' => 'CPMK-2', 'description' => 'Mengelola data kunjungan']);
    $this->cpmk3 = $this->course->cpmks()->create(['code' => 'CPMK-3', 'description' => 'Menyusun laporan']);
    $this->class = PracticumClass::query()->create(['course_id' => $this->course->id, 'academic_term_id' => $this->term->id, 'lecturer_id' => $this->lecturer->id, 'name' => '4A']);
    $this->a = User::factory()->mahasiswa()->create(['name' => 'Andi Analitik']);
    $this->b = User::factory()->mahasiswa()->create(['name' => 'Bunga Analitik']);
    $this->class->students()->sync([$this->a->id, $this->b->id]);

    $this->s1 = analyticsSession($this->class, [$this->cpmk1, $this->cpmk2], ['U-01'], '2027-03-01');
    $this->s2 = analyticsSession($this->class, [$this->cpmk2], ['U-01', 'U-02'], '2027-03-08');
    analyticsWork($this->s1, $this->a, 80);
    $this->bFirst = analyticsWork($this->s1, $this->b, 90);
    analyticsWork($this->s2, $this->a, 70);
    analyticsWork($this->s2, $this->b, null, present: false);
});

it('menghitung contoh rancangan: CPMK-1 85, CPMK-2 80, nilai praktikum A 75', function () {
    $recap = ClassGradeRecap::for($this->class);
    $cpmk = collect($recap->cpmkRows)->keyBy(fn (array $r) => $r['cpmk']->code);

    expect($cpmk['CPMK-1'])->toMatchArray(['average' => 85.0, 'students' => 2, 'sessions' => 1, 'entries' => 2])
        ->and($cpmk['CPMK-2'])->toMatchArray(['average' => 80.0, 'students' => 2, 'sessions' => 2, 'entries' => 3])
        ->and($cpmk['CPMK-3'])->toMatchArray(['average' => null, 'students' => 0, 'sessions' => 0]);

    [$rowA, $rowB] = $recap->rows;
    expect($rowA['name'])->toBe('Andi Analitik')
        ->and($rowA['practicum'])->toBe(75.0)
        ->and($rowA['scores'])->toBe([$this->s1->id => 80.0, $this->s2->id => 70.0])
        ->and($rowA['cpmk'])->toBe([$this->cpmk1->id => 80.0, $this->cpmk2->id => 75.0, $this->cpmk3->id => null])
        ->and($rowB['practicum'])->toBe(90.0)
        ->and($rowB['scores'][$this->s2->id])->toBeNull()
        ->and($recap->stats)->toMatchArray([
            'students' => 2, 'sessions' => 2, 'graded_sessions' => 2, 'graded_students' => 2,
            'average' => 82.5, 'max' => 90.0, 'min' => 75.0,
        ]);
});

it('memakai nilai penyesuaian per anggota dan mengabaikan mahasiswa yang sudah keluar kelas', function () {
    $this->bFirst->memberAdjustments()->create(['user_id' => $this->b->id, 'adjusted_score' => 60, 'reason' => 'Kontribusi kurang']);

    $cpmk = collect(ClassGradeRecap::for($this->class)->cpmkRows)->keyBy(fn (array $r) => $r['cpmk']->code);
    expect($cpmk['CPMK-1']['average'])->toBe(70.0);

    $this->class->students()->detach($this->b->id);
    $recap = ClassGradeRecap::for($this->class->refresh());
    $cpmk = collect($recap->cpmkRows)->keyBy(fn (array $r) => $r['cpmk']->code);

    expect($recap->rows)->toHaveCount(1)
        ->and($cpmk['CPMK-1']['average'])->toBe(80.0)
        ->and($cpmk['CPMK-2']['average'])->toBe(75.0);
});

it('kartu beranda dosen hanya memuat kelas miliknya di semester aktif', function () {
    $otherLecturer = User::factory()->dosen()->create();
    $other = PracticumClass::query()->create(['course_id' => $this->course->id, 'academic_term_id' => $this->term->id, 'lecturer_id' => $otherLecturer->id, 'name' => '4B']);
    $other->students()->sync([$this->b->id]);
    analyticsWork(analyticsSession($other, [$this->cpmk1], ['U-01'], '2027-03-02'), $this->b, 10);

    $oldTerm = AcademicTerm::query()->create(['name' => 'Ganjil Uji', 'starts_on' => '2026-08-01', 'ends_on' => '2027-01-31', 'is_active' => false]);
    $old = PracticumClass::query()->create(['course_id' => $this->course->id, 'academic_term_id' => $oldTerm->id, 'lecturer_id' => $this->lecturer->id, 'name' => '3A']);
    $old->students()->sync([$this->a->id]);
    analyticsWork(analyticsSession($old, [$this->cpmk1], ['U-01'], '2026-10-01'), $this->a, 20);

    $cards = CpmkAnalytics::forLecturer($this->lecturer);
    $rows = collect($cards[0]['rows'])->keyBy(fn (array $r) => $r['cpmk']->code);

    expect($cards)->toHaveCount(1)
        ->and($cards[0]['course']->code)->toBe('ANL-101')
        ->and($cards[0]['classes']->pluck('name')->all())->toBe(['4A'])
        ->and($cards[0]['graded'])->toBe(3)
        ->and($rows['CPMK-1']['average'])->toBe(85.0)
        ->and($rows['CPMK-2']['average'])->toBe(80.0)
        ->and(CpmkAnalytics::forLecturer($this->lecturer, $oldTerm)[0]['rows'][0]['average'])->toBe(20.0)
        ->and(CpmkAnalytics::forLecturer($otherLecturer)[0]['rows'][0]['average'])->toBe(10.0);
});

it('menyusun laporan semester: ringkasan, per mata kuliah, CPMK, unit, dan kegiatan lab', function () {
    analyticsSession($this->class, [$this->cpmk1], ['U-03'], '2027-03-15', SessionStatus::Planned);

    $report = SemesterReport::for($this->term);

    expect($report->summary)->toMatchArray([
        'courses' => 1, 'classes' => 1, 'students' => 2, 'lecturers' => 1, 'scenarios' => 2,
        'sessions_planned' => 3, 'sessions_held' => 2,
        'attendance' => 75.0, // 3 presensi ÷ (2 mahasiswa × 2 sesi terlaksana)
        'submissions' => 4, 'graded' => 3,
        'average' => 82.5,
    ]);

    expect($report->courses[0])->toMatchArray([
        'classes' => ['4A'], 'lecturers' => [$this->lecturer->name], 'students' => 2, 'sessions_held' => 2,
        'attendance' => 75.0, 'submissions' => 4, 'graded' => 3, 'average' => 82.5, 'min' => 75.0, 'max' => 90.0,
    ]);

    $cpmk = collect($report->cpmks[0]['rows'])->keyBy(fn (array $r) => $r['cpmk']->code);
    expect($cpmk['CPMK-1']['average'])->toBe(85.0)
        ->and($cpmk['CPMK-2']['average'])->toBe(80.0)
        ->and(SemesterReportExporter::cpmkNote($cpmk['CPMK-3']))->toBe('Belum dilatih')
        ->and(SemesterReportExporter::cpmkNote($cpmk['CPMK-1']))->toBe('');

    $units = collect($report->units)->keyBy(fn (array $r) => $r['unit']->code);
    expect($units['U-01'])->toMatchArray(['sessions' => 2, 'attendance' => 3])
        ->and($units['U-02'])->toMatchArray(['sessions' => 1, 'attendance' => 1])
        ->and($units['U-03'])->toMatchArray(['sessions' => 0, 'attendance' => 0])
        ->and($units)->not->toHaveKey('U-04');

    expect($report->lab->get('sessions.planned'))->toBe(3)
        ->and($report->lab->get('sessions.held'))->toBe(2)
        ->and($report->period())->toBe('01 Feb 2027 – 31 Jul 2027');
});

it('angka ekspor rekap kelas sama dengan layar', function () {
    $recap = ClassGradeRecap::for($this->class);
    $students = ClassGradeExporter::studentLines($recap);
    $cpmks = ClassGradeExporter::cpmkLines($recap);

    expect($students[8])->toBe(['No', 'NIM', 'Nama', '01 Mar · Skenario 2027-03-01', '08 Mar · Skenario 2027-03-08', 'Nilai praktikum', 'Rata-rata CPMK-1', 'Rata-rata CPMK-2', 'Rata-rata CPMK-3'])
        ->and($students[9])->toBe([1, $this->a->nim, 'Andi Analitik', 80.0, 70.0, 75.0, 80.0, 75.0, null])
        ->and(collect($students)->first(fn ($l) => ($l[0] ?? null) === 'Rata-rata kelas'))->toBe(['Rata-rata kelas', 82.5])
        ->and($cpmks[2])->toBe(['CPMK-1', 'Menjelaskan alur pendaftaran', 1, 2, 2, 85.0]);
});

it('mengunduh rekap kelas untuk dosen pengampu dan Kepala Lab, menolak yang lain', function () {
    $this->actingAs($this->lecturer)->get(route('lecturer.classes.grades.export', [$this->class, 'xlsx']))
        ->assertOk()->assertHeader('content-disposition', 'attachment; filename=nilai-cpmk-anl-101-kelas-4a-'.now()->format('Ymd').'.xlsx');

    $csv = $this->actingAs($this->lecturer)->get(route('lecturer.classes.grades.export', [$this->class, 'csv']));
    $csv->assertOk();
    expect($csv->streamedContent())->toContain('Nilai praktikum')->toContain('"Rata-rata kelas";82,5')->toContain('CPMK-1;"Menjelaskan alur pendaftaran";1;2;2;85');

    $head = User::factory()->kepalaLab()->create();
    $this->actingAs($head)->get(route('admin.classes.grades.export', [$this->class, 'csv']))->assertOk();

    $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.classes.grades.export', [$this->class, 'csv']))->assertForbidden();
    $this->actingAs($this->a)->get(route('lecturer.classes.grades.export', [$this->class, 'csv']))->assertForbidden();
});

it('mengunduh laporan semester hanya untuk Kepala Lab', function () {
    $head = User::factory()->kepalaLab()->create();

    $this->actingAs($head)->get(route('admin.semester-report.export', ['semester' => $this->term->id]))
        ->assertOk()->assertDownload('laporan-semester-genap-uji-20262027-'.now()->format('Ymd').'.xlsx');

    $this->actingAs(User::factory()->laboran()->create())->get(route('admin.semester-report.export'))->assertForbidden();
    $this->actingAs($this->lecturer)->get(route('admin.semester-report.export'))->assertForbidden();
});
