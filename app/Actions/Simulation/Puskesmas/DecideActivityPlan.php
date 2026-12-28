<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\ActivityPlanStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlan;
use App\Simulation\SimContext;

/**
 * Kepala Puskesmas menyetujui atau mengembalikan RUK/RPK yang diajukan (keputusan user 29 Des 2026).
 * Pengembalian wajib beralasan; rencana yang disetujui tidak diubah lagi.
 */
class DecideActivityPlan
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimActivityPlan $plan, bool $approve, ?string $note = null): SimActivityPlan
    {
        $this->sim->authorize(SimAbility::ApproveActivityPlans);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($plan);

        if ($plan->status !== ActivityPlanStatus::Submitted) {
            throw new BusinessRuleException("{$plan->plan_number} tidak sedang menunggu persetujuan.");
        }

        $note = $approve ? HrRules::text($note, 1000) : HrRules::reason($note, 'pengembalian');

        $plan->update([
            'status' => $approve ? ActivityPlanStatus::Approved : ActivityPlanStatus::Returned,
            'decided_by' => auth()->id(),
            'decider_sim_role' => $this->sim->current->role()?->value,
            'decided_at' => now(),
            'decision_note' => $note,
        ]);

        $this->sim->activity->log(
            $approve ? 'activity_plan_approved' : 'activity_plan_returned',
            ($approve ? 'Menyetujui ' : 'Mengembalikan ').$plan->plan_number,
            $plan,
            ['note' => $note],
        );

        return $plan;
    }
}
