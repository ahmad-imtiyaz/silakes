<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\StockOpnameStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockOpname;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas lokasi memulai stok opname: saldo sistem setiap bets yang bersaldo dibekukan sebagai
 * angka pembanding (dokumen Bu Arum: "Bandingkan hitungan fisik dan saldo sistem").
 * Satu lokasi hanya boleh punya satu opname yang belum selesai.
 */
class StartStockOpname
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimStockLocation $location, ?string $notes = null): SimStockOpname
    {
        LogisticsRules::authorizeAt($this->sim, $location);

        return DB::transaction(function () use ($location, $notes): SimStockOpname {
            $open = SimStockOpname::query()
                ->where('sim_stock_location_id', $location->id)
                ->whereIn('status', [StockOpnameStatus::Counting->value, StockOpnameStatus::Submitted->value])
                ->lockForUpdate()
                ->value('opname_number');

            if ($open !== null) {
                throw new BusinessRuleException("{$location->name} masih punya opname {$open} yang belum selesai.");
            }

            $batches = SimStockBatch::query()
                ->join('sim_items', 'sim_items.id', '=', 'sim_stock_batches.sim_item_id')
                ->where('sim_stock_batches.sim_stock_location_id', $location->id)
                ->where('sim_stock_batches.quantity', '>', 0)
                ->orderBy('sim_items.code')
                ->orderByRaw('case when sim_stock_batches.expires_on is null then 1 else 0 end')
                ->orderBy('sim_stock_batches.expires_on')
                ->orderBy('sim_stock_batches.received_at')
                ->select('sim_stock_batches.*')
                ->lockForUpdate()
                ->get();

            if ($batches->isEmpty()) {
                throw new BusinessRuleException("Tidak ada stok bersaldo di {$location->name} untuk diopname.");
            }

            $opname = SimStockOpname::query()->create([
                'sim_facility_id' => $location->sim_facility_id,
                'opname_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'OPN'),
                'sim_stock_location_id' => $location->id,
                'status' => StockOpnameStatus::Counting,
                'started_at' => now(),
                'counted_by' => auth()->id(),
                'counter_sim_role' => $this->sim->current->role()?->value,
                'notes' => LogisticsRules::text($notes),
            ]);

            foreach ($batches as $batch) {
                $opname->lines()->create([
                    'sim_stock_batch_id' => $batch->id,
                    'sim_item_id' => $batch->sim_item_id,
                    'system_quantity' => $batch->quantity,
                ]);
            }

            $this->sim->activity->log('stock_opname_started', "Memulai stok opname {$opname->opname_number} di {$location->name}", $opname, [
                'lines' => $batches->count(),
            ]);

            return $opname;
        });
    }
}
