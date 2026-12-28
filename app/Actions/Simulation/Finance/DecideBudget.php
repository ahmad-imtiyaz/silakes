<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\BudgetStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBudget;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan menyetujui atau menolak usulan anggaran yang diajukan. Baris usulan yang
 * disetujui menjadi pagu (dokumen Bu Arum: "... sumber dana, serta persetujuan").
 */
class DecideBudget
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimBudget $budget, ?string $note = null): SimBudget
    {
        return $this->decide($budget, BudgetStatus::Approved, FinanceRules::text($note));
    }

    public function reject(SimBudget $budget, string $reason): SimBudget
    {
        return $this->decide($budget, BudgetStatus::Rejected, FinanceRules::reason($reason, 'penolakan'));
    }

    private function decide(SimBudget $budget, BudgetStatus $status, ?string $note): SimBudget
    {
        $this->sim->authorize(SimAbility::ApproveFinance);
        $this->sim->assertInWorkspace($budget);

        return DB::transaction(function () use ($budget, $status, $note): SimBudget {
            $budget = SimBudget::query()->with(['lines', 'costCenter'])->lockForUpdate()->findOrFail($budget->id);

            if ($budget->status !== BudgetStatus::Submitted) {
                throw new BusinessRuleException("Usulan {$budget->budget_number} berstatus {$budget->status->label()}; hanya usulan yang diajukan yang bisa diputuskan.");
            }

            $budget->update(['status' => $status, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $note]);

            $approved = $status === BudgetStatus::Approved;
            $this->sim->activity->log($approved ? 'budget_approved' : 'budget_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." usulan anggaran {$budget->budget_number} {$budget->costCenter->name}", $budget, [
                    'total' => $budget->total(),
                ], $note);

            return $budget;
        });
    }
}
