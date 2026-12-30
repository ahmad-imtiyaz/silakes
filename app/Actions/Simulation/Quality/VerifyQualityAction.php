<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\QualityActionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityActionEvent;
use App\Simulation\Quality\QualityActionSources;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Menilai efektivitas tindakan ("verifikasi efektivitas sebelum tindakan ditutup"). Efektif → ditutup;
 * tidak efektif → kembali dikerjakan dengan tenggat baru, bukti lama tersimpan di riwayat. Tim Mutu
 * menilai semua tindakan, kecuali tindakan dari temuan audit yang dinilai Auditor.
 */
class VerifyQualityAction
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQualityAction $action, bool $effective, mixed $note, mixed $newDueOn = null): SimQualityAction
    {
        $this->sim->authorize(QualityActionSources::verifyAbility($action));
        QualityRules::facility();
        $this->sim->assertInWorkspace($action);

        if ($action->status !== QualityActionStatus::AwaitingVerification) {
            throw new BusinessRuleException("Tindak lanjut {$action->action_number} belum punya bukti pelaksanaan yang menunggu verifikasi.");
        }

        $text = QualityRules::required($note, 'catatan penilaian efektivitas', 5, 2000);
        $newDue = null;
        if (! $effective) {
            $newDue = HrRules::date($newDueOn, 'tenggat baru');
            if ($newDue->lte(CarbonImmutable::today())) {
                throw new BusinessRuleException('Tenggat baru harus setelah hari ini.');
            }
        }

        return DB::transaction(function () use ($action, $effective, $text, $newDue): SimQualityAction {
            $event = [
                'sim_quality_action_id' => $action->id,
                'user_id' => auth()->id(),
                'sim_role' => $this->sim->current->role()?->value,
                'occurred_at' => now(),
            ];

            if ($effective) {
                $action->update([
                    'status' => QualityActionStatus::Closed,
                    'effectiveness_note' => $text,
                    'verified_by' => auth()->id(),
                    'verifier_sim_role' => $this->sim->current->role()?->value,
                    'verified_at' => now(),
                    'closed_on' => today()->toDateString(),
                ]);
                SimQualityActionEvent::query()->create($event + ['event' => 'effective', 'note' => $text]);
                $this->sim->activity->log('quality_action_closed', "Menilai {$action->action_number} efektif dan menutupnya", $action);

                return $action;
            }

            SimQualityActionEvent::query()->create($event + [
                'event' => 'ineffective',
                'note' => $text.' — bukti sebelumnya: '.$action->evidence,
                'previous_due_on' => $action->due_on->toDateString(),
                'new_due_on' => $newDue->toDateString(),
            ]);

            $action->update([
                'status' => QualityActionStatus::Open,
                'due_on' => $newDue->toDateString(),
                'effectiveness_note' => $text,
                'evidence' => null,
                'evidence_doc_number' => null,
                'evidence_by' => null,
                'evidence_sim_role' => null,
                'evidence_at' => null,
            ]);

            $this->sim->activity->log('quality_action_reopened', "Menilai {$action->action_number} tidak efektif; tenggat baru {$newDue->translatedFormat('d M Y')}", $action, reason: $text);

            return $action;
        });
    }
}
