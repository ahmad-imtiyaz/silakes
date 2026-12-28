<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockUsage;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Unit pemakai mencatat pemakaian barang (dokumen Bu Arum: "Catat pemakaian di unit").
 * Saldo unit berkurang dengan urutan FEFO, lalu FIFO. Nilai rupiahnya menjadi bahan biaya unit U-05B.
 */
class RecordStockUsage
{
    public function __construct(private SimContext $sim, private StockLedger $ledger) {}

    public function handle(SimStockLocation $location, SimItem $item, int $quantity, ?string $purpose = null): SimStockUsage
    {
        $this->sim->assertInWorkspace($location, $item);

        if (! $location->isUnit()) {
            throw new BusinessRuleException('Pemakaian dicatat di lokasi unit pemakai (mis. IGD), bukan di gudang.');
        }

        LogisticsRules::authorizeAt($this->sim, $location);

        if ($quantity <= 0) {
            throw new BusinessRuleException('Jumlah pemakaian harus lebih dari nol.');
        }

        return DB::transaction(function () use ($location, $item, $quantity, $purpose): SimStockUsage {
            $picks = $this->ledger->allocate($item, $location, $quantity);

            $usage = SimStockUsage::query()->create([
                'sim_facility_id' => $location->sim_facility_id,
                'usage_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'PKI'),
                'sim_stock_location_id' => $location->id,
                'sim_item_id' => $item->id,
                'quantity' => $quantity,
                'purpose' => LogisticsRules::text($purpose),
                'used_at' => now(),
                'used_by' => auth()->id(),
                'user_sim_role' => $this->sim->current->role()?->value,
            ]);
            $reference = new StockReference(SimStockUsage::REFERENCE, $usage->id, $usage->usage_number);

            foreach ($picks as $pick) {
                $this->ledger->stockOut($pick['batch'], $pick['quantity'], StockMovementType::Usage, $reference, $usage->purpose);
            }

            $this->sim->activity->log('stock_used', "Mencatat pemakaian {$item->quantityLabel($quantity)} {$item->name} di {$location->name}", $usage, [
                'usage_number' => $usage->usage_number,
                'quantity' => $quantity,
            ]);

            return $usage;
        });
    }
}
