<?php

namespace App\Actions\Practicum;

use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\SessionLogbook;
use App\Models\PracticumSession;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menutup sesi (running → closed). Presensi berhenti, ruang simulasi menjadi mode baca,
 * hasil yang belum dikumpulkan dianggap dikumpulkan agar bisa dinilai, dan logbook lab
 * (Lampiran 3) dibuat otomatis.
 */
class CloseSession
{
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

            $session->update(['status' => SessionStatus::Closed]);
            SessionLogbook::write($session);

            activity('app')->event('session_closed')->causedBy($by)->performedOn($session)
                ->withProperties(['auto_submitted' => $pending->count()])
                ->log('Sesi praktikum ditutup');

            return $pending->count();
        });
    }
}
