<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabActionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\LabActionPlan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Kepala Lab memverifikasi bukti RTL (Lampiran 1 aspek G: tindak lanjut diverifikasi): diterima → selesai,
 * ditolak → kembali terbuka dengan catatan wajib.
 */
class VerifyLabActionPlan
{
    public function handle(LabActionPlan $plan, bool $accepted, ?string $note, User $by): LabActionPlan
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($plan->status !== LabActionStatus::AwaitingVerification) {
            throw new BusinessRuleException('RTL ini tidak sedang menunggu verifikasi.');
        }
        $note = trim((string) $note);
        if (! $accepted && mb_strlen($note) < 5) {
            throw new BusinessRuleException('Tulis catatan mengapa bukti belum diterima (minimal 5 karakter).');
        }

        $plan->update($accepted
            ? ['status' => LabActionStatus::Done, 'verified_at' => now(), 'verified_by' => $by->id, 'verify_note' => $note ?: null]
            : ['status' => LabActionStatus::Open, 'verify_note' => $note, 'completed_at' => null]);
        activity('app')->event($accepted ? 'lab_action_verified' : 'lab_action_returned')->causedBy($by)->performedOn($plan)
            ->withProperties(['note' => $note ?: null])
            ->log(($accepted ? 'RTL diverifikasi selesai: ' : 'RTL dikembalikan: ').$plan->number);

        return $plan;
    }
}
