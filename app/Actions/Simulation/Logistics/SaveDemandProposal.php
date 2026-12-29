<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimDemandProposal;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Unit pemakai mengusulkan kebutuhan satu barang untuk satu bulan (bahan rencana kebutuhan).
 * Satu unit hanya punya satu usulan per barang per bulan: menyimpan lagi berarti mengubahnya,
 * jumlah 0 berarti menghapusnya.
 */
class SaveDemandProposal
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimStockLocation $unit, SimItem $item, CarbonInterface $period, int $quantity, ?string $note = null): ?SimDemandProposal
    {
        $this->sim->authorize(SimAbility::RequestStock);
        $this->sim->assertInWorkspace($unit, $item);

        if (! $unit->isUnit()) {
            throw new BusinessRuleException('Usulan kebutuhan diajukan oleh unit pemakai. Pilih lokasi unit (mis. IGD).');
        }

        $period = CarbonImmutable::instance($period)->startOfMonth();

        if ($period->lt(ProcurementPlanner::firstPlannableMonth())) {
            throw new BusinessRuleException('Usulan hanya untuk bulan berjalan atau bulan berikutnya, bukan bulan yang sudah lewat.');
        }

        if ($quantity < 0 || $quantity > 1_000_000) {
            throw new BusinessRuleException('Jumlah usulan harus antara 0 dan 1.000.000.');
        }

        if (! $item->is_active) {
            throw new BusinessRuleException("{$item->name} sudah tidak aktif dan tidak bisa diusulkan.");
        }

        if ($item->is_asset) {
            throw new BusinessRuleException("{$item->name} adalah barang aset, bukan barang persediaan, jadi tidak masuk usulan kebutuhan.");
        }

        // Hanya rencana kebutuhan bulanan yang mengunci usulan unit (usulan pemesanan ulang tidak memakai usulan unit).
        $locked = SimProcurementPlan::query()
            ->where('kind', ProcurementPlanKind::Monthly->value)
            ->whereDate('period', $period->toDateString())
            ->whereIn('status', [ProcurementPlanStatus::Submitted->value, ProcurementPlanStatus::Approved->value])
            ->value('plan_number');

        if ($locked !== null) {
            throw new BusinessRuleException("Rencana kebutuhan {$locked} untuk bulan {$period->translatedFormat('F Y')} sudah diajukan, jadi usulan bulan itu tidak bisa diubah lagi.");
        }

        return DB::transaction(function () use ($unit, $item, $period, $quantity, $note): ?SimDemandProposal {
            $existing = SimDemandProposal::query()
                ->where('sim_stock_location_id', $unit->id)
                ->where('sim_item_id', $item->id)
                ->whereDate('period', $period->toDateString())
                ->lockForUpdate()
                ->first();

            if ($quantity === 0) {
                if ($existing !== null) {
                    $existing->delete();
                    $this->sim->activity->log('demand_proposal_deleted', "Menghapus usulan kebutuhan {$item->name} dari {$unit->name} untuk {$period->translatedFormat('F Y')}", null, [
                        'item' => $item->code,
                        'location' => $unit->code,
                    ]);
                }

                return null;
            }

            $values = [
                'sim_facility_id' => $unit->sim_facility_id,
                'quantity' => $quantity,
                'note' => LogisticsRules::text($note),
                'proposed_by' => auth()->id(),
                'proposer_sim_role' => $this->sim->current->role()?->value,
            ];

            $proposal = $existing === null
                ? SimDemandProposal::query()->create([...$values, 'sim_stock_location_id' => $unit->id, 'sim_item_id' => $item->id, 'period' => $period->toDateString()])
                : tap($existing)->update($values);

            $this->sim->activity->log('demand_proposal_saved', "Mengusulkan kebutuhan {$item->quantityLabel($quantity)} {$item->name} dari {$unit->name} untuk {$period->translatedFormat('F Y')}", $proposal, [
                'quantity' => $quantity,
            ]);

            return $proposal;
        });
    }
}
