<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tombol "Susun dari RUK disetujui": RPK (RPK-) baru berisi salinan baris RUK, satu baris per bulan
 * pelaksanaan yang belum lewat. Tanggal tiap baris dikosongkan dan diisi PJ Program sebelum diajukan
 * (rancangan 14: "menyalin baris RUK, lalu tiap baris diberi tanggal"). Kebutuhan biaya RUK (setahun)
 * dibagi rata ke bulan-bulannya.
 */
class BuildRpkFromRuk
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimActivityPlan $ruk): SimActivityPlan
    {
        $this->sim->authorize(SimAbility::ManageActivityPlans);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($ruk);

        if ($ruk->type !== ActivityPlanType::Ruk) {
            throw new BusinessRuleException('RPK disusun dari RUK.');
        }

        if ($ruk->status !== ActivityPlanStatus::Approved) {
            throw new BusinessRuleException("{$ruk->plan_number} belum disetujui Kepala Puskesmas.");
        }

        $existing = SimActivityPlan::query()->where('type', ActivityPlanType::Rpk->value)
            ->where('sim_program_id', $ruk->sim_program_id)->where('year', $ruk->year)->value('plan_number');
        if ($existing !== null) {
            throw new BusinessRuleException("RPK program ini untuk tahun {$ruk->year} sudah ada ({$existing}).");
        }

        $now = now();
        if ($ruk->year < $now->year) {
            throw new BusinessRuleException("Tahun {$ruk->year} sudah lewat; RPK tidak lagi disusun.");
        }
        $firstMonth = $ruk->year === $now->year ? $now->month : 1;

        return DB::transaction(function () use ($ruk, $firstMonth): SimActivityPlan {
            $rpk = SimActivityPlan::query()->create([
                'plan_number' => $this->sim->numbers->puskesmasNumber($this->sim->workspace(), 'RPK'),
                'type' => ActivityPlanType::Rpk,
                'sim_program_id' => $ruk->sim_program_id,
                'year' => $ruk->year,
                'source_plan_id' => $ruk->id,
                'status' => ActivityPlanStatus::Draft,
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
            ]);

            $position = 0;
            foreach ($ruk->lines()->get() as $line) {
                $months = array_values(array_filter($line->planned_months ?? [], fn (int $month) => $month >= $firstMonth));
                $monthly = count($line->planned_months ?? []) > 0 ? round((float) $line->cost_estimate / count($line->planned_months ?? []), 2) : 0.0;

                foreach ($months as $month) {
                    SimActivityPlanLine::query()->create([
                        'sim_activity_plan_id' => $rpk->id,
                        'ruk_line_id' => $line->id,
                        'position' => ++$position,
                        'activity_kind' => $line->activity_kind,
                        'name' => $line->name,
                        'objective' => $line->objective,
                        'target_value' => $line->target_value,
                        'target_unit' => $line->target_unit,
                        'sim_region_id' => $line->sim_region_id,
                        'sim_network_unit_id' => $line->sim_network_unit_id,
                        'location' => $line->location,
                        'planned_months' => [$month],
                        'planned_on' => null,
                        'executor_employee_id' => $line->executor_employee_id,
                        'cost_estimate' => $monthly,
                        'notes' => null,
                    ]);
                }
            }

            if ($position === 0) {
                throw new BusinessRuleException("Bulan pelaksanaan di {$ruk->plan_number} sudah lewat semua; tidak ada baris RPK yang bisa disusun.");
            }

            $this->sim->activity->log('activity_plan_created', "Menyusun {$rpk->plan_number} dari {$ruk->plan_number} ({$position} baris)", $rpk, ['type' => 'rpk', 'source' => $ruk->plan_number]);

            return $rpk;
        });
    }
}
