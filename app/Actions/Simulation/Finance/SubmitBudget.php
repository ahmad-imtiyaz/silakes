<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\BudgetStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBudget;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Mengajukan draf usulan anggaran ke Pemberi Persetujuan.
 */
class SubmitBudget
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimBudget $budget): SimBudget
    {
        $this->sim->authorize(SimAbility::ProposeBudget);
        $this->sim->assertInWorkspace($budget);

        return DB::transaction(function () use ($budget): SimBudget {
            $budget = SimBudget::query()->with(['lines', 'costCenter'])->lockForUpdate()->findOrFail($budget->id);

            if ($budget->status !== BudgetStatus::Draft) {
                throw new BusinessRuleException("Usulan {$budget->budget_number} berstatus {$budget->status->label()}; hanya draf yang bisa diajukan.");
            }

            if ($budget->lines->isEmpty()) {
                throw new BusinessRuleException('Isi minimal satu baris usulan sebelum diajukan.');
            }

            $budget->update(['status' => BudgetStatus::Submitted, 'submitted_at' => now()]);
            $this->sim->activity->log('budget_submitted', "Mengajukan usulan anggaran {$budget->budget_number} {$budget->costCenter->name}", $budget, [
                'total' => $budget->total(),
            ]);

            return $budget;
        });
    }
}
