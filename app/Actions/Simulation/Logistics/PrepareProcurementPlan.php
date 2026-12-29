<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Pengadaan menyusun rencana kebutuhan satu bulan. Setiap barang aktif mendapat satu
 * baris berisi saldo, konsumsi bulan lalu, usulan unit, stok minimum, dan hasil rumus; jumlah
 * usulan awalnya sama dengan hasil rumus.
 */
class PrepareProcurementPlan
{
    public function __construct(private SimContext $sim, private ProcurementPlanner $planner) {}

    public function handle(CarbonInterface $period, ?string $notes = null): SimProcurementPlan
    {
        $this->sim->authorize(SimAbility::ManageProcurement);
        $period = CarbonImmutable::instance($period)->startOfMonth();

        if ($period->lt(ProcurementPlanner::firstPlannableMonth())) {
            throw new BusinessRuleException('Rencana kebutuhan hanya untuk bulan berjalan atau bulan berikutnya.');
        }

        return DB::transaction(function () use ($period, $notes): SimProcurementPlan {
            $existing = SimProcurementPlan::query()
                ->where('kind', ProcurementPlanKind::Monthly->value)
                ->whereDate('period', $period->toDateString())
                ->where('status', '!=', ProcurementPlanStatus::Rejected->value)
                ->lockForUpdate()
                ->value('plan_number');

            if ($existing !== null) {
                throw new BusinessRuleException("Bulan {$period->translatedFormat('F Y')} sudah punya rencana kebutuhan {$existing}. Satu bulan hanya satu rencana (kecuali rencana sebelumnya ditolak).");
            }

            $items = SimItem::query()->stockable()->where('is_active', true)->orderBy('code')->get();

            if ($items->isEmpty()) {
                throw new BusinessRuleException('Belum ada barang aktif untuk direncanakan.');
            }

            $consumptionMonth = ProcurementPlanner::consumptionMonth();
            $plan = SimProcurementPlan::query()->create([
                'sim_facility_id' => SimStockLocation::query()->orderBy('id')->value('sim_facility_id'),
                'plan_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), ProcurementPlanKind::Monthly->prefix()),
                'kind' => ProcurementPlanKind::Monthly,
                'period' => $period->toDateString(),
                'consumption_month' => $consumptionMonth->toDateString(),
                'status' => ProcurementPlanStatus::Draft,
                'calculated_at' => now(),
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
                'notes' => LogisticsRules::text($notes),
            ]);

            foreach ($items as $item) {
                $figures = $this->planner->figures($item, $period, $consumptionMonth);
                $plan->lines()->create([
                    ...$figures,
                    'sim_item_id' => $item->id,
                    'proposed_quantity' => $figures['calculated_quantity'],
                    'unit_price' => round($this->planner->estimatedPrice($item), 2),
                ]);
            }

            $this->sim->activity->log('procurement_plan_prepared', "Menyusun rencana kebutuhan {$plan->plan_number} untuk {$period->translatedFormat('F Y')}", $plan, [
                'lines' => $items->count(),
            ]);

            return $plan;
        });
    }
}
