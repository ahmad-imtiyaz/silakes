<?php

namespace App\Grading;

use App\Enums\SubmissionStatus;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\RubricCriterion;
use App\Models\SimWorkspace;
use Illuminate\Support\Collection;

/**
 * Rekap nilai satu sesi praktikum: satu baris per mahasiswa kelas, dengan skor per kriteria
 * (milik kelompoknya), nilai rubrik, penyesuaian, dan nilai akhir. Dipakai layar, Excel/CSV, dan cetak.
 */
final class GradeRecap
{
    /**
     * @param  Collection<int, RubricCriterion>  $criteria
     * @param  list<array{no: int, nim: ?string, name: string, group: string, present: bool, status: string, scores: array<int, ?int>, rubric_score: ?float, adjusted: ?float, reason: ?string, final: ?float, submission_id: ?int}>  $rows
     * @param  array{students: int, graded: int, pending: int, average: ?float, max: ?float, min: ?float}  $stats
     */
    public function __construct(
        public readonly PracticumSession $session,
        public readonly Collection $criteria,
        public readonly array $rows,
        public readonly array $stats,
    ) {}

    public static function for(PracticumSession $session): self
    {
        $session->loadMissing(['scenario.rubric', 'practicumClass.course', 'practicumClass.lecturer', 'practicumClass.students']);

        $criteria = $session->scenario->rubric?->criteria()->with('levels')->orderBy('position')->get() ?? collect();
        $workspaces = $session->workspaces()->with(['owner', 'memberUsers', 'submission.scores', 'submission.memberAdjustments'])->get();
        $present = $session->attendances()->pluck('user_id')->map(fn ($id) => (int) $id)->all();

        $rows = [];
        foreach ($session->practicumClass->students->sortBy('name')->values() as $index => $student) {
            /** @var SimWorkspace|null $workspace */
            $workspace = $workspaces->first(fn (SimWorkspace $w) => $w->hasMember($student));
            $submission = $workspace?->submission;
            $graded = $submission?->status === SubmissionStatus::Graded;
            $adjustment = $graded ? $submission->adjustmentFor($student) : null;

            $rows[] = [
                'no' => $index + 1,
                'nim' => $student->nim,
                'name' => $student->name,
                'group' => self::groupName($workspace),
                'present' => in_array($student->id, $present, true),
                'status' => $submission?->status->label() ?? 'Belum ada ruang simulasi',
                'scores' => $criteria->mapWithKeys(fn (RubricCriterion $c) => [$c->id => $graded ? $submission->scores->firstWhere('rubric_criterion_id', $c->id)?->score : null])->all(),
                'rubric_score' => $graded ? (float) $submission->final_score : null,
                'adjusted' => $adjustment !== null ? (float) $adjustment->adjusted_score : null,
                'reason' => $adjustment?->reason,
                'final' => $graded ? $submission->scoreFor($student) : null,
                'submission_id' => $submission?->id,
            ];
        }

        $finals = array_values(array_filter(array_column($rows, 'final'), fn ($v) => $v !== null));

        return new self($session, $criteria, $rows, [
            'students' => count($rows),
            'graded' => count($finals),
            'pending' => count($rows) - count($finals),
            'average' => $finals === [] ? null : round(array_sum($finals) / count($finals), 2),
            'max' => $finals === [] ? null : max($finals),
            'min' => $finals === [] ? null : min($finals),
        ]);
    }

    public static function groupName(?SimWorkspace $workspace): string
    {
        return match (true) {
            $workspace === null => '–',
            $workspace->owner instanceof PracticumGroup => $workspace->owner->name,
            default => 'Individu',
        };
    }

    public static function number(?float $value): string
    {
        if ($value === null) {
            return '–';
        }

        $text = number_format($value, 2, ',', '.');

        return rtrim(rtrim($text, '0'), ',');
    }

    public function fileName(string $extension): string
    {
        $class = $this->session->practicumClass;

        return sprintf('nilai-%s-kelas-%s-%s.%s', strtolower($class->course->code), strtolower($class->name), $this->session->starts_at->format('Ymd'), $extension);
    }
}
