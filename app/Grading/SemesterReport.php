<?php

namespace App\Grading;

use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Lab\ActivityReport;
use App\Lab\Quality\LabQualityTermReport;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\Submission;
use App\Models\Unit;
use App\Scenarios\ScenarioOptions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Laporan semester untuk Prodi/Fakultas (rancangan 17 bagian D, deck hal. 15; bagian F mutu lab ditambah di
 * Langkah 28). Layar, cetak, dan ekspor .xlsx membaca kelas ini sehingga angkanya selalu sama.
 *
 * - Cakupan = kelas praktikum milik semester itu; sesi terlaksana = berstatus Ditutup atau Dinilai.
 * - Kehadiran = Σ presensi ÷ Σ (mahasiswa kelas × sesi terlaksana) × 100%.
 * - Nilai dihitung dari sesi terlaksana. Rata-rata, tertinggi, terendah = nilai praktikum mahasiswa per
 *   kelas (rata-rata sesi dinilai, tanpa bobot); rata-rata CPMK = pasangan (mahasiswa, sesi).
 * - Ringkasan kegiatan lab memakai `ActivityReport` pada rentang tanggal semester.
 * - Bagian F mutu lab memakai `LabQualityTermReport` (angka beku bila indikator semester sudah ditetapkan).
 */
final class SemesterReport
{
    /** Status sesi yang dihitung "terlaksana". */
    public const HELD = [SessionStatus::Closed, SessionStatus::Evaluated];

    /**
     * @param  array{courses: int, classes: int, students: int, lecturers: int, scenarios: int, sessions_planned: int, sessions_held: int, attendance: ?float, submissions: int, graded: int, average: ?float}  $summary
     * @param  list<array{course: Course, class_ids: list<int>, classes: list<string>, lecturers: list<string>, students: int, sessions_held: int, attendance: ?float, submissions: int, graded: int, average: ?float, min: ?float, max: ?float}>  $courses
     * @param  list<array{course: Course, rows: list<array{cpmk: Cpmk, sessions: int, students: int, entries: int, average: ?float}>}>  $cpmks
     * @param  list<array{unit: Unit, sessions: int, attendance: int}>  $units
     * @param  array<string, mixed>  $quality  bagian F mutu lab (`LabQualityTermReport`)
     */
    public function __construct(
        public readonly AcademicTerm $term,
        public readonly array $summary,
        public readonly array $courses,
        public readonly array $cpmks,
        public readonly array $units,
        public readonly ActivityReport $lab,
        public readonly array $quality = [],
    ) {}

    public static function for(AcademicTerm $term): self
    {
        $classes = PracticumClass::query()->where('academic_term_id', $term->id)
            ->with(['course.cpmks', 'lecturer:id,name', 'students:id', 'sessions' => fn ($q) => $q->withCount('attendances'), 'sessions.scenario.cpmks:id', 'sessions.scenario.units:id,code'])
            ->orderBy('name')->get();
        $classes->each(fn (PracticumClass $class) => $class->sessions->each(fn (PracticumSession $s) => $s->setRelation('practicumClass', $class)));

        $sessions = new EloquentCollection($classes->flatMap->sessions->all());
        $held = $sessions->filter(fn (PracticumSession $s) => in_array($s->status, self::HELD, true))->values();
        $scores = GradedScores::forSessions($held);
        // Status hasil kerja per sesi terlaksana (satu kueri untuk ringkasan dan per mata kuliah).
        $submissions = Submission::query()->whereHas('workspace', fn ($q) => $q->whereIn('practicum_session_id', $held->modelKeys()))
            ->with('workspace:id,practicum_session_id')->get(['id', 'sim_workspace_id', 'status'])
            ->map(fn (Submission $s) => ['session_id' => (int) $s->workspace->practicum_session_id, 'graded' => $s->status === SubmissionStatus::Graded]);

        $courses = $classes->groupBy('course_id')->map(fn (Collection $group) => self::courseRow($group, $held, $scores, $submissions))
            ->sortBy(fn (array $row) => $row['course']->code)->values();

        return new self($term, [
            'courses' => $courses->count(),
            'classes' => $classes->count(),
            'students' => $classes->flatMap(fn (PracticumClass $c) => $c->students->modelKeys())->unique()->count(),
            'lecturers' => $classes->pluck('lecturer_id')->unique()->count(),
            'scenarios' => $held->pluck('scenario_id')->unique()->count(),
            'sessions_planned' => $sessions->count(),
            'sessions_held' => $held->count(),
            'attendance' => self::attendance($held),
            'submissions' => $submissions->count(),
            'graded' => $submissions->where('graded', true)->count(),
            'average' => GradedScores::mean($scores->practicumScores()),
        ], $courses->all(), $courses->map(fn (array $row) => [
            'course' => $row['course'],
            'rows' => CpmkAnalytics::rows(
                $row['course']->cpmks,
                $held->filter(fn (PracticumSession $s) => $s->practicumClass->course_id === $row['course']->id)->values(),
                $scores->where(fn (array $e) => in_array($e['class_id'], $row['class_ids'], true)),
            ),
        ])->all(), self::units($held), ActivityReport::for(CarbonImmutable::parse($term->starts_on), CarbonImmutable::parse($term->ends_on)), LabQualityTermReport::for($term));
    }

    /**
     * @param  Collection<int, PracticumClass>  $group
     * @param  Collection<int, PracticumSession>  $held
     * @param  Collection<int, array{session_id: int, graded: bool}>  $submissions
     * @return array{course: Course, class_ids: list<int>, classes: list<string>, lecturers: list<string>, students: int, sessions_held: int, attendance: ?float, submissions: int, graded: int, average: ?float, min: ?float, max: ?float}
     */
    private static function courseRow(Collection $group, Collection $held, GradedScores $scores, Collection $submissions): array
    {
        $classIds = array_map('intval', $group->modelKeys());
        $courseHeld = $held->filter(fn (PracticumSession $s) => in_array((int) $s->practicum_class_id, $classIds, true))->values();
        $practicum = array_values($scores->where(fn (array $e) => in_array($e['class_id'], $classIds, true))->practicumScores());
        $submissions = $submissions->whereIn('session_id', array_map('intval', $courseHeld->modelKeys()));

        return [
            'course' => $group->first()->course,
            'class_ids' => $classIds,
            'classes' => $group->pluck('name')->values()->all(),
            'lecturers' => $group->pluck('lecturer.name')->unique()->values()->all(),
            'students' => $group->flatMap(fn (PracticumClass $c) => $c->students->modelKeys())->unique()->count(),
            'sessions_held' => $courseHeld->count(),
            'attendance' => self::attendance($courseHeld),
            'submissions' => $submissions->count(),
            'graded' => $submissions->where('graded', true)->count(),
            'average' => GradedScores::mean($practicum),
            'min' => $practicum === [] ? null : min($practicum),
            'max' => $practicum === [] ? null : max($practicum),
        ];
    }

    /**
     * Kehadiran (%) satu kumpulan sesi terlaksana, satu desimal.
     *
     * @param  Collection<int, PracticumSession>  $held
     */
    public static function attendance(Collection $held): ?float
    {
        $expected = $held->sum(fn (PracticumSession $s) => $s->practicumClass->students->count());

        return $expected === 0 ? null : round($held->sum('attendances_count') / $expected * 100, 1);
    }

    /**
     * Unit praktik yang dipakai: sesi lintas unit dihitung di setiap unitnya.
     *
     * @param  Collection<int, PracticumSession>  $held
     * @return list<array{unit: Unit, sessions: int, attendance: int}>
     */
    private static function units(Collection $held): array
    {
        return Unit::query()->whereIn('code', ScenarioOptions::UNIT_CODES)->orderBy('code')->get()->map(function (Unit $unit) use ($held) {
            $sessions = $held->filter(fn (PracticumSession $s) => $s->scenario->units->contains('id', $unit->id));

            return ['unit' => $unit, 'sessions' => $sessions->count(), 'attendance' => (int) $sessions->sum('attendances_count')];
        })->all();
    }

    public function period(): string
    {
        return CarbonImmutable::parse($this->term->starts_on)->translatedFormat('d M Y').' – '.CarbonImmutable::parse($this->term->ends_on)->translatedFormat('d M Y');
    }

    public function fileName(string $extension): string
    {
        return 'laporan-semester-'.str($this->term->name)->slug().'-'.now()->format('Ymd').'.'.$extension;
    }
}
