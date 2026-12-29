<?php

namespace App\Actions\Grading;

use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AutoFeedback;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Dosen mengembalikan hasil yang sudah dikumpulkan agar diperbaiki (sesi masih berjalan).
 */
class ReopenSubmission
{
    public function __construct(private AutoFeedback $autoFeedback) {}

    public function handle(Submission $submission, string $reason, User $by): Submission
    {
        Gate::forUser($by)->authorize('grade', $submission);

        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Tuliskan apa yang perlu diperbaiki.');
        }

        if ($submission->status !== SubmissionStatus::Submitted) {
            throw new BusinessRuleException('Hanya hasil berstatus Dikumpulkan yang bisa dikembalikan.');
        }

        if ($submission->workspace->session->status !== SessionStatus::Running) {
            throw new BusinessRuleException('Sesi sudah ditutup, jadi hasil tidak bisa dikembalikan untuk diperbaiki.');
        }

        $submission->update([
            'status' => SubmissionStatus::InProgress,
            'submitted_at' => null,
            'feedback' => $reason,
        ]);
        $this->autoFeedback->clear($submission);

        activity('app')->event('submission_reopened')->causedBy($by)->performedOn($submission)
            ->withProperties(['reason' => $reason])
            ->log('Hasil kerja dikembalikan untuk diperbaiki');

        return $submission;
    }
}
