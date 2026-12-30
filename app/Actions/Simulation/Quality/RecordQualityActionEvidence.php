<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityActionEvent;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit (PJ unit) atau Tim Mutu mencatat bukti pelaksanaan: uraian + nomor dokumen pendukung
 * (tanpa unggah berkas, rancangan 21 tafsiran 12). Tindakan lalu menunggu penilaian efektivitas.
 */
class RecordQualityActionEvidence
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQualityAction $action, mixed $evidence, mixed $documentNumber = null): SimQualityAction
    {
        $this->sim->authorize(SimAbility::RecordActionEvidence);
        QualityRules::facility();
        $this->sim->assertInWorkspace($action);

        if ($action->status !== QualityActionStatus::Open) {
            throw new BusinessRuleException("Tindak lanjut {$action->action_number} tidak sedang dikerjakan.");
        }

        $text = QualityRules::required($evidence, 'bukti pelaksanaan', 10, 3000);
        $doc = HrRules::text($documentNumber, 100);

        return DB::transaction(function () use ($action, $text, $doc): SimQualityAction {
            $action->update([
                'evidence' => $text,
                'evidence_doc_number' => $doc,
                'evidence_by' => auth()->id(),
                'evidence_sim_role' => $this->sim->current->role()?->value,
                'evidence_at' => now(),
                'completed_at' => $action->completed_at ?? now(),
                'status' => QualityActionStatus::AwaitingVerification,
            ]);

            SimQualityActionEvent::query()->create([
                'sim_quality_action_id' => $action->id,
                'event' => 'evidence',
                'note' => $text.($doc ? " (dokumen {$doc})" : ''),
                'user_id' => auth()->id(),
                'sim_role' => $this->sim->current->role()?->value,
                'occurred_at' => now(),
            ]);

            $late = $action->isOverdue() ? ' (lewat tenggat)' : '';
            $this->sim->activity->log('quality_action_evidence', "Mencatat bukti pelaksanaan {$action->action_number}{$late}", $action);

            return $action;
        });
    }
}
