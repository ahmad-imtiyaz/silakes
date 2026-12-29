<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\Logistics\ReorderPlanner;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Pengadaan menyusun usulan pemesanan ulang (`RPU-`) dari barang yang mencapai titik pesan ulang
 * (Tahap 3, rancangan 18). Satu baris per barang, jumlah usulan awal = stok maksimum − (stok layak + dalam proses).
 * Usulan lalu mengikuti alur rencana kebutuhan: ubah (alasan wajib), ajukan, setujui, buat pesanan.
 */
class PrepareReorderPlan
{
    public function __construct(private SimContext $sim, private ReorderPlanner $reorder, private ProcurementPlanner $planner) {}

    public function handle(?string $notes = null): SimProcurementPlan
    {
        $this->sim->authorize(SimAbility::ManageProcurement);

        return DB::transaction(function () use ($notes): SimProcurementPlan {
            $draft = SimProcurementPlan::query()
                ->where('kind', ProcurementPlanKind::Reorder->value)
                ->where('status', ProcurementPlanStatus::Draft->value)
                ->lockForUpdate()
                ->value('plan_number');

            if ($draft !== null) {
                throw new BusinessRuleException("Masih ada usulan pemesanan ulang {$draft} yang berstatus draf. Ajukan atau selesaikan usulan itu dulu.");
            }

            $candidates = $this->reorder->candidates();

            if ($candidates->isEmpty()) {
                throw new BusinessRuleException('Belum ada barang yang mencapai titik pesan ulang.');
            }

            $plan = SimProcurementPlan::query()->create([
                'sim_facility_id' => SimStockLocation::query()->orderBy('id')->value('sim_facility_id'),
                'plan_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), ProcurementPlanKind::Reorder->prefix()),
                'kind' => ProcurementPlanKind::Reorder,
                'period' => CarbonImmutable::now()->startOfMonth()->toDateString(),
                'consumption_month' => ProcurementPlanner::consumptionMonth()->toDateString(),
                'status' => ProcurementPlanStatus::Draft,
                'calculated_at' => now(),
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
                'notes' => LogisticsRules::text($notes),
            ]);

            foreach ($candidates as $figures) {
                $values = $figures->lineValues();
                $plan->lines()->create([
                    ...$values,
                    'sim_item_id' => $figures->item->id,
                    'proposed_quantity' => $values['calculated_quantity'],
                    'unit_price' => round($this->planner->estimatedPrice($figures->item), 2),
                ]);
            }

            $this->sim->activity->log('reorder_plan_prepared', "Menyusun usulan pemesanan ulang {$plan->plan_number}", $plan, [
                'items' => $candidates->map(fn ($figures) => $figures->item->code)->all(),
            ]);

            return $plan;
        });
    }
}
