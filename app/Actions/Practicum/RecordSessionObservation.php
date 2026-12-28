<?php

namespace App\Actions\Practicum;

use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumSession;
use App\Models\SessionObservation;
use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Mencatat observasi dosen selama sesi (bukti pelaksanaan, deck hal. 16 & Panduan Bab VI 6.2).
 * Boleh untuk seluruh kelas atau satu kelompok; bisa ditambah sampai sesi dinilai.
 */
class RecordSessionObservation
{
    public const MAX_LENGTH = 2000;

    public function handle(PracticumSession $session, User $by, string $note, ?int $workspaceId = null): SessionObservation
    {
        Gate::forUser($by)->authorize('manage', $session);

        if (! in_array($session->status, [SessionStatus::Ready, SessionStatus::Running, SessionStatus::Closed], true)) {
            throw new BusinessRuleException('Catatan observasi hanya bisa ditulis setelah sesi disiapkan dan sebelum sesi dinilai.');
        }

        $data = Validator::make(['note' => trim($note)], [
            'note' => ['required', 'string', 'max:'.self::MAX_LENGTH],
        ], [], ['note' => 'catatan observasi'])->validate();

        if ($workspaceId !== null) {
            $workspace = SimWorkspace::query()->whereKey($workspaceId)->where('practicum_session_id', $session->id)->first();
            if ($workspace === null) {
                throw new BusinessRuleException('Kelompok tidak ditemukan pada sesi ini.');
            }
        }

        return SessionObservation::query()->create([
            'practicum_session_id' => $session->id,
            'sim_workspace_id' => $workspaceId,
            'author_id' => $by->id,
            'note' => $data['note'],
        ]);
    }
}
