<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\FollowUpStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFollowUpAction;
use App\Simulation\SimContext;

/**
 * Memperbarui status RTL (direncanakan → berjalan → selesai), juga setelah lembar evaluasi final.
 * Status selesai wajib diberi catatan hasil; setiap perubahan dicatat di jejak aktivitas.
 */
class UpdateFollowUpStatus
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimFollowUpAction $action, FollowUpStatus $status, ?string $note = null): SimFollowUpAction
    {
        $this->sim->authorize(SimAbility::ManageProgramEvaluations);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($action);

        $note = $status === FollowUpStatus::Done ? HrRules::text($note, 2000) : HrRules::text($note, 2000) ?? $action->status_note;
        if ($status === FollowUpStatus::Done && ($note === null || mb_strlen($note) < 5)) {
            throw new BusinessRuleException('Status selesai wajib diberi catatan hasil (minimal 5 karakter).');
        }

        $previous = $action->status;
        if ($previous === $status && $note === $action->status_note) {
            throw new BusinessRuleException("{$action->action_number} sudah berstatus {$status->label()}.");
        }

        $action->update([
            'status' => $status,
            'status_note' => $note,
            'done_on' => $status === FollowUpStatus::Done ? now()->toDateString() : null,
        ]);

        $this->sim->activity->log('follow_up_status_updated', "Status {$action->action_number}: {$previous->label()} → {$status->label()}", $action, [
            'from' => $previous->value,
            'to' => $status->value,
        ], $note);

        return $action;
    }
}
