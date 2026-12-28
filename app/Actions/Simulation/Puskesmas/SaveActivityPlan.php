<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimProgram;
use App\Simulation\SimContext;

/**
 * PJ Program menyusun Rencana Usulan Kegiatan (RUK-, satu per program per tahun) atau memperbarui catatan
 * rencana yang masih draf/dikembalikan (dokumen Bu Arum U-06, Perencanaan kegiatan). RPK tidak dibuat di
 * sini, tetapi disusun dari RUK yang sudah disetujui (BuildRpkFromRuk) agar kegiatan bisa ditelusuri.
 */
class SaveActivityPlan
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  sim_program_id, year, notes
     */
    public function handle(array $data, ?SimActivityPlan $plan = null): SimActivityPlan
    {
        $this->sim->authorize(SimAbility::ManageActivityPlans);
        PuskesmasRules::facility();
        $notes = HrRules::text($data['notes'] ?? null, 2000);

        if ($plan !== null) {
            $this->sim->assertInWorkspace($plan);
            if (! $plan->status->isEditable()) {
                throw new BusinessRuleException("{$plan->plan_number} sudah {$plan->status->label()} dan tidak bisa diubah.");
            }

            $plan->update(['notes' => $notes]);
            $this->sim->activity->log('activity_plan_updated', "Memperbarui catatan {$plan->plan_number}", $plan);

            return $plan;
        }

        $program = SimProgram::query()->find((int) ($data['sim_program_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih program.');
        if (! $program->is_active) {
            throw new BusinessRuleException("Program {$program->code} tidak aktif.");
        }

        $year = (int) ($data['year'] ?? 0);
        $thisYear = now()->year;
        if ($year < $thisYear - 1 || $year > $thisYear + 1) {
            throw new BusinessRuleException('Tahun rencana: tahun lalu, tahun ini, atau tahun depan.');
        }

        $existing = SimActivityPlan::query()->where('type', ActivityPlanType::Ruk->value)
            ->where('sim_program_id', $program->id)->where('year', $year)->value('plan_number');
        if ($existing !== null) {
            throw new BusinessRuleException("RUK program {$program->code} tahun {$year} sudah ada ({$existing}). Perbaiki rencana itu bila dikembalikan.");
        }

        $plan = SimActivityPlan::query()->create([
            'plan_number' => $this->sim->numbers->puskesmasNumber($this->sim->workspace(), 'RUK'),
            'type' => ActivityPlanType::Ruk,
            'sim_program_id' => $program->id,
            'year' => $year,
            'status' => ActivityPlanStatus::Draft,
            'notes' => $notes,
            'prepared_by' => auth()->id(),
            'preparer_sim_role' => $this->sim->current->role()?->value,
        ]);

        $this->sim->activity->log('activity_plan_created', "Menyusun {$plan->plan_number} program {$program->code} tahun {$year}", $plan, ['type' => 'ruk']);

        return $plan;
    }
}
