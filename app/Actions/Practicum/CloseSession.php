<?php

namespace App\Actions\Practicum;

use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AutoFeedback;
use App\Lab\SessionLogbook;
use App\Models\PracticumSession;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menutup sesi (running → closed). Presensi berhenti, ruang simulasi menjadi mode baca,
 * hasil yang belum dikumpulkan dianggap dikumpulkan agar bisa dinilai, dan logbook lab
 * (Lampiran 3) dibuat otomatis. Hasil kerja yang belum punya cuplikan umpan balik otomatis dibekukan sekarang.
 */
class CloseSession
{
    public function __construct(private AutoFeedback $autoFeedback) {}

    /**
     * @return int jumlah hasil kerja yang dikumpulkan otomatis
     */
    public function handle(PracticumSession $session, User $by): int
    {
        Gate::forUser($by)->authorize('manage', $session);

        if ($session->status !== SessionStatus::Running) {
            throw new BusinessRuleException('Hanya sesi yang sedang berjalan yang bisa ditutup.');
        }

        return DB::transaction(function () use ($session, $by): int {
            $pending = Submission::query()
                ->whereIn('sim_workspace_id', $session->workspaces()->select('id'))
                ->where('status', SubmissionStatus::InProgress->value)
                ->get();

            foreach ($pending as $submission) {
                $submission->update(['status' => SubmissionStatus::Submitted, 'submitted_at' => now()]);
                activity('app')->event('submission_auto_submitted')->causedBy($by)->performedOn($submission)
                    ->log('Hasil kerja dikumpulkan otomatis saat sesi ditutup');
            }

            // Umpan balik otomatis: yang dikumpulkan lebih awal sudah dibekukan saat itu.
            Submission::query()
                ->whereIn('sim_workspace_id', $session->workspaces()->select('id'))
                ->whereIn('status', [SubmissionStatus::Submitted->value, SubmissionStatus::Graded->value])
                ->whereNull('auto_feedback')
                ->get()
                ->each(fn (Submission $submission) => $this->autoFeedback->capture($submission));

            $session->update(['status' => SessionStatus::Closed]);
            SessionLogbook::write($session);

            activity('app')->event('session_closed')->causedBy($by)->performedOn($session)
                ->withProperties(['auto_submitted' => $pending->count()])
                ->log('Sesi praktikum ditutup');

            return $pending->count();
        });
    }
}
