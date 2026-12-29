<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\SupplierEvaluationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan menyetujui atau menolak evaluasi pemasok yang diajukan. Evaluasi yang ditolak
 * tidak bisa diubah lagi; Petugas Pengadaan menyusun evaluasi baru.
 */
class DecideSupplierEvaluation
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimSupplierEvaluation $evaluation, ?string $note = null): SimSupplierEvaluation
    {
        return $this->decide($evaluation, SupplierEvaluationStatus::Approved, LogisticsRules::text($note));
    }

    public function reject(SimSupplierEvaluation $evaluation, string $reason): SimSupplierEvaluation
    {
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan penolakan (minimal 5 karakter).');
        }

        return $this->decide($evaluation, SupplierEvaluationStatus::Rejected, $reason);
    }

    private function decide(SimSupplierEvaluation $evaluation, SupplierEvaluationStatus $status, ?string $note): SimSupplierEvaluation
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($evaluation);

        return DB::transaction(function () use ($evaluation, $status, $note): SimSupplierEvaluation {
            $evaluation = SimSupplierEvaluation::query()->with('supplier')->lockForUpdate()->findOrFail($evaluation->id);

            if ($evaluation->status !== SupplierEvaluationStatus::Submitted) {
                throw new BusinessRuleException("Evaluasi {$evaluation->evaluation_number} berstatus {$evaluation->status->label()}; hanya evaluasi yang diajukan yang bisa diputuskan.");
            }

            $evaluation->update(['status' => $status, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $note]);

            $approved = $status === SupplierEvaluationStatus::Approved;
            $this->sim->activity->log($approved ? 'supplier_evaluation_approved' : 'supplier_evaluation_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." evaluasi pemasok {$evaluation->evaluation_number} ({$evaluation->supplier->name})", $evaluation, [
                    'score' => $evaluation->score,
                    'recommendation' => $evaluation->recommendation?->value,
                ], $note);

            return $evaluation;
        });
    }
}
