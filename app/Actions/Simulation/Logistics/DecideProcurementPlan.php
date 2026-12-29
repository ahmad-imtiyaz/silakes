<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProcurementPlan;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan menyetujui atau menolak rencana kebutuhan yang diajukan
 * (dokumen Bu Arum: "Catat persetujuan, pesanan, kuantitas, harga, dan status pemenuhan").
 */
class DecideProcurementPlan
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimProcurementPlan $plan, ?string $note = null): SimProcurementPlan
    {
        return $this->decide($plan, ProcurementPlanStatus::Approved, LogisticsRules::text($note));
    }

    public function reject(SimProcurementPlan $plan, string $reason): SimProcurementPlan
    {
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan penolakan (minimal 5 karakter).');
        }

        return $this->decide($plan, ProcurementPlanStatus::Rejected, $reason);
    }

    private function decide(SimProcurementPlan $plan, ProcurementPlanStatus $status, ?string $note): SimProcurementPlan
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($plan);

        return DB::transaction(function () use ($plan, $status, $note): SimProcurementPlan {
            $plan = SimProcurementPlan::query()->with('lines')->lockForUpdate()->findOrFail($plan->id);

            if ($plan->status !== ProcurementPlanStatus::Submitted) {
                throw new BusinessRuleException("Rencana {$plan->plan_number} berstatus {$plan->status->label()}; hanya rencana yang diajukan yang bisa diputuskan.");
            }

            $plan->update(['status' => $status, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $note]);

            $approved = $status === ProcurementPlanStatus::Approved;
            // Usulan pemesanan ulang (Tahap 3) punya peristiwa sendiri agar terhitung di kartu hasil kerjanya.
            $prefix = $plan->kind === ProcurementPlanKind::Reorder ? 'reorder_plan' : 'procurement_plan';
            $this->sim->activity->log($approved ? "{$prefix}_approved" : "{$prefix}_rejected",
                ($approved ? 'Menyetujui' : 'Menolak')." rencana kebutuhan {$plan->plan_number}", $plan, [
                    'total' => $plan->total(),
                ], $note);

            return $plan;
        });
    }
}
