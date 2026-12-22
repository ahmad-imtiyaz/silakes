<?php

namespace App\Actions\Grading;

use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\RubricCalculator;
use App\Models\PracticumSession;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menilai hasil kerja dengan rubrik: skor per kriteria → nilai akhir otomatis, umpan balik,
 * dan (mode kelompok) penyesuaian nilai per anggota yang wajib beralasan.
 * Nilai boleh diperbaiki; setiap perubahan tercatat di jejak aktivitas.
 */
class GradeSubmission
{
    public const MIN_REASON = 5;

    /**
     * @param  array<int|string, int|string|null>  $scores  id kriteria => skor
     * @param  array<int|string, array{score?: float|int|string|null, reason?: string|null}>  $adjustments  id anggota => penyesuaian
     */
    public function handle(Submission $submission, array $scores, ?string $feedback, array $adjustments, User $by): Submission
    {
        Gate::forUser($by)->authorize('grade', $submission);

        if (! in_array($submission->status, [SubmissionStatus::Submitted, SubmissionStatus::Graded], true)) {
            throw new BusinessRuleException('Hasil kerja ini belum dikumpulkan, jadi belum bisa dinilai.');
        }

        $workspace = $submission->workspace;
        $session = $workspace->session;
        $rubric = $session->scenario->rubric ?? throw new BusinessRuleException('Skenario belum memiliki rubrik penilaian.');
        $criteria = $rubric->criteria()->with('levels')->orderBy('position')->get();

        $clean = [];
        $missing = [];
        foreach ($criteria as $criterion) {
            $value = $scores[$criterion->id] ?? null;
            $score = is_numeric($value) ? (int) $value : null;

            if ($score === null) {
                $missing[] = $criterion->name;

                continue;
            }

            if (! in_array($score, RubricCalculator::scale($criterion), true)) {
                throw new BusinessRuleException("Skor untuk \"{$criterion->name}\" harus 1 sampai ".RubricCalculator::maxScore($criterion).'.');
            }

            $clean[$criterion->id] = $score;
        }

        if ($missing !== []) {
            throw new BusinessRuleException('Pilih skor untuk semua kriteria. Belum dinilai: '.implode(', ', $missing).'.');
        }

        $memberAdjustments = $this->adjustments($submission, $adjustments);
        $final = RubricCalculator::final($criteria, $clean);
        $previous = $submission->status === SubmissionStatus::Graded ? (float) $submission->final_score : null;

        DB::transaction(function () use ($submission, $criteria, $clean, $memberAdjustments, $final, $feedback, $by, $previous, $session): void {
            foreach ($criteria as $criterion) {
                $submission->scores()->updateOrCreate(['rubric_criterion_id' => $criterion->id], ['score' => $clean[$criterion->id]]);
            }
            $submission->scores()->whereNotIn('rubric_criterion_id', $criteria->modelKeys())->delete();

            $submission->memberAdjustments()->whereNotIn('user_id', array_keys($memberAdjustments))->delete();
            foreach ($memberAdjustments as $userId => $adjustment) {
                $submission->memberAdjustments()->updateOrCreate(['user_id' => $userId], [
                    'adjusted_score' => $adjustment['score'],
                    'reason' => $adjustment['reason'],
                ]);
            }

            $submission->update([
                'status' => SubmissionStatus::Graded,
                'final_score' => $final,
                'feedback' => $feedback !== null && trim($feedback) !== '' ? trim($feedback) : null,
                'graded_by' => $by->id,
                'graded_at' => now(),
            ]);

            activity('app')->event($previous === null ? 'submission_graded' : 'submission_regraded')
                ->causedBy($by)->performedOn($submission)
                ->withProperties([
                    'previous_score' => $previous,
                    'final_score' => $final,
                    'scores' => $clean,
                    'adjustments' => $memberAdjustments,
                ])
                ->log($previous === null ? 'Hasil kerja dinilai' : 'Nilai hasil kerja diperbarui');

            $this->markSessionEvaluated($session, $by);
        });

        return $submission->refresh();
    }

    /**
     * @param  array<int|string, array{score?: float|int|string|null, reason?: string|null}>  $input
     * @return array<int, array{score: float, reason: string}>
     */
    private function adjustments(Submission $submission, array $input): array
    {
        $members = $submission->workspace->members()->keyBy('id');
        $result = [];

        foreach ($input as $userId => $adjustment) {
            $value = $adjustment['score'] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $member = $members->get((int) $userId) ?? throw new BusinessRuleException('Penyesuaian nilai hanya untuk anggota kelompok ini.');

            if ($submission->workspace->owner_type !== 'group') {
                throw new BusinessRuleException('Penyesuaian nilai per anggota hanya untuk mode kelompok.');
            }

            $score = is_numeric($value) ? round((float) $value, 2) : -1;
            if ($score < 0 || $score > 100) {
                throw new BusinessRuleException("Nilai penyesuaian {$member->name} harus 0 sampai 100.");
            }

            $reason = trim((string) ($adjustment['reason'] ?? ''));
            if (mb_strlen($reason) < self::MIN_REASON) {
                throw new BusinessRuleException("Tuliskan alasan penyesuaian nilai {$member->name}.");
            }

            $result[$member->id] = ['score' => $score, 'reason' => $reason];
        }

        return $result;
    }

    /** Sesi yang sudah ditutup menjadi "Dinilai" setelah semua hasil kerjanya dinilai. */
    private function markSessionEvaluated(PracticumSession $session, User $by): void
    {
        if ($session->status !== SessionStatus::Closed) {
            return;
        }

        $ungraded = Submission::query()
            ->whereIn('sim_workspace_id', $session->workspaces()->select('id'))
            ->where('status', '!=', SubmissionStatus::Graded->value)
            ->exists();

        if (! $ungraded) {
            $session->update(['status' => SessionStatus::Evaluated]);
            activity('app')->event('session_evaluated')->causedBy($by)->performedOn($session)->log('Semua hasil kerja sesi sudah dinilai');
        }
    }
}
