<?php

namespace App\Grading;

use App\Models\Cpmk;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Rekap nilai satu kelas: mahasiswa × sesi, nilai praktikum, dan rata-rata per CPMK
 * (rancangan 17 bagian C, deck hal. 13). Dipakai layar, cetak, dan ekspor .xlsx/.csv.
 *
 * - Nilai praktikum mahasiswa = rata-rata sesi yang sudah dinilai, tanpa bobot; sesi yang belum
 *   dinilai atau tidak diikuti ditulis "–".
 * - Rata-rata kelas, tertinggi, dan terendah dihitung dari nilai praktikum mahasiswa.
 * - Rata-rata CPMK dihitung dari pasangan (mahasiswa, sesi), lihat `CpmkAnalytics`.
 */
final class ClassGradeRecap
{
    /**
     * @param  Collection<int, PracticumSession>  $sessions
     * @param  Collection<int, Cpmk>  $cpmks
     * @param  list<array{no: int, nim: ?string, name: string, scores: array<int, ?float>, practicum: ?float, graded: int, cpmk: array<int, ?float>}>  $rows
     * @param  list<array{cpmk: Cpmk, sessions: int, students: int, entries: int, average: ?float}>  $cpmkRows
     * @param  array{students: int, sessions: int, graded_sessions: int, graded_students: int, average: ?float, max: ?float, min: ?float}  $stats
     */
    public function __construct(
        public readonly PracticumClass $class,
        public readonly Collection $sessions,
        public readonly Collection $cpmks,
        public readonly array $rows,
        public readonly array $cpmkRows,
        public readonly array $stats,
    ) {}

    public static function for(PracticumClass $class): self
    {
        $class->loadMissing(['course.cpmks', 'academicTerm', 'lecturer', 'students']);

        $sessions = $class->sessions()->with(['scenario:id,title', 'scenario.cpmks:id,code'])->orderBy('starts_at')->get();
        $sessions->each(fn (PracticumSession $s) => $s->setRelation('practicumClass', $class));
        $scores = GradedScores::forSessions($sessions);
        $cpmks = $class->course->cpmks->sortBy('code', SORT_NATURAL)->values();

        $rows = [];
        foreach ($class->students->sortBy('name')->values() as $index => $student) {
            /** @var User $student */
            $mine = $scores->forStudent($student);

            $rows[] = [
                'no' => $index + 1,
                'nim' => $student->nim,
                'name' => $student->name,
                'scores' => $sessions->mapWithKeys(fn (PracticumSession $s) => [$s->id => $mine->score($s->id, $student->id)])->all(),
                'practicum' => $mine->average(),
                'graded' => $mine->count(),
                'cpmk' => $cpmks->mapWithKeys(fn (Cpmk $c) => [$c->id => $mine->forCpmk($c->id)->average()])->all(),
            ];
        }

        $practicum = array_values(array_filter(array_column($rows, 'practicum'), fn ($v) => $v !== null));

        return new self($class, $sessions, $cpmks, $rows, CpmkAnalytics::rows($cpmks, $sessions, $scores), [
            'students' => count($rows),
            'sessions' => $sessions->count(),
            'graded_sessions' => $scores->sessionCount(),
            'graded_students' => count($practicum),
            'average' => GradedScores::mean($practicum),
            'max' => $practicum === [] ? null : max($practicum),
            'min' => $practicum === [] ? null : min($practicum),
        ]);
    }

    /** Judul kolom sesi: tanggal + judul skenario. */
    public static function sessionLabel(PracticumSession $session): string
    {
        return $session->starts_at->translatedFormat('d M').' · '.$session->scenario->title;
    }

    public function fileName(string $extension): string
    {
        return sprintf('nilai-cpmk-%s-kelas-%s-%s.%s', strtolower($this->class->course->code), strtolower($this->class->name), now()->format('Ymd'), $extension);
    }
}
