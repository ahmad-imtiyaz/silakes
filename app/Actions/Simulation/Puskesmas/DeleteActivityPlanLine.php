<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimProgramActivity;
use App\Simulation\SimContext;

/**
 * Menghapus baris rencana yang masih draf/dikembalikan dan belum dirujuk kegiatan atau baris RPK.
 */
class DeleteActivityPlanLine
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimActivityPlanLine $line): void
    {
        $this->sim->authorize(SimAbility::ManageActivityPlans);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($line);
        $plan = $line->plan;

        if (! $plan->status->isEditable()) {
            throw new BusinessRuleException("{$plan->plan_number} sudah {$plan->status->label()} dan tidak bisa diubah.");
        }

        if (SimProgramActivity::query()->where('sim_activity_plan_line_id', $line->id)->exists()
            || SimActivityPlanLine::query()->where('ruk_line_id', $line->id)->exists()) {
            throw new BusinessRuleException('Baris ini sudah dirujuk kegiatan atau baris RPK, jadi tidak bisa dihapus.');
        }

        $name = $line->name;
        $line->delete();
        $this->sim->activity->log('activity_plan_line_deleted', "Menghapus baris \"{$name}\" dari {$plan->plan_number}", $plan);
    }
}
