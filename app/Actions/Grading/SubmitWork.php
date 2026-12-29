<?php

namespace App\Actions\Grading;

use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AutoFeedback;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengumpulkan hasil kerja: refleksi wajib, lalu ruang simulasi terkunci (mode baca)
 * sampai dinilai atau dikembalikan dosen. Kunci jawaban yang relevan dibekukan sebagai umpan balik otomatis.
 */
class SubmitWork
{
    public const MIN_REFLECTION = 20;

    public function __construct(private AutoFeedback $autoFeedback) {}

    public function handle(Submission $submission, string $reflection, User $by): Submission
    {
        Gate::forUser($by)->authorize('work', $submission);

        $reflection = trim($reflection);
        if (mb_strlen($reflection) < self::MIN_REFLECTION) {
            throw new BusinessRuleException('Tulis refleksi minimal '.self::MIN_REFLECTION.' karakter sebelum mengumpulkan.');
        }

        $submission->update([
            'status' => SubmissionStatus::Submitted,
            'reflection' => $reflection,
            'submitted_at' => now(),
        ]);
        $this->autoFeedback->capture($submission);

        $workspace = $submission->workspace;
        $steps = $workspace->session->scenario->steps()->count();

        activity('app')->event('submission_submitted')->causedBy($by)->performedOn($submission)
            ->withProperties([
                'sim_workspace_id' => $workspace->id,
                'steps_done' => $workspace->stepProgress()->count(),
                'steps_total' => $steps,
            ])
            ->log('Hasil kerja dikumpulkan');

        return $submission;
    }
}
