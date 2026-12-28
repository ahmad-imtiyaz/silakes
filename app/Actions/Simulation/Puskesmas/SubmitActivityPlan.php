<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlan;
use App\Simulation\SimContext;

/**
 * PJ Program mengajukan RUK/RPK ke Kepala Puskesmas. Rencana harus punya baris; semua baris RPK bertanggal.
 */
class SubmitActivityPlan
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimActivityPlan $plan): SimActivityPlan
    {
        $this->sim->authorize(SimAbility::ManageActivityPlans);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($plan);

        if (! $plan->status->isEditable()) {
            throw new BusinessRuleException("{$plan->plan_number} sudah {$plan->status->label()}.");
        }

        $lines = $plan->lines()->get();
        if ($lines->isEmpty()) {
            throw new BusinessRuleException("Tambahkan baris kegiatan ke {$plan->plan_number} sebelum diajukan.");
        }

        if ($plan->type === ActivityPlanType::Rpk && ($undated = $lines->whereNull('planned_on')->count()) > 0) {
            throw new BusinessRuleException("Masih ada {$undated} baris RPK tanpa tanggal pelaksanaan. Isi tanggalnya dulu.");
        }

        $plan->update(['status' => ActivityPlanStatus::Submitted, 'submitted_at' => now()]);
        $this->sim->activity->log('activity_plan_submitted', "Mengajukan {$plan->plan_number} ke Kepala Puskesmas", $plan, ['lines' => $lines->count()]);

        return $plan;
    }
}
