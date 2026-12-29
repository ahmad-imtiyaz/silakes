<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockTransfer;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Unit pemakai meminta barang ke satu gudang (dokumen Bu Arum: "Catat permintaan dan persetujuan").
 * Satu permintaan = satu gudang sumber; barang Farmasi/BMHP dan barang Umum diminta terpisah.
 */
class RequestStock
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<int, int>  $quantities  id barang => jumlah (satuan dasar)
     */
    public function handle(SimStockLocation $destination, SimStockLocation $source, array $quantities, ?string $notes = null): SimStockTransfer
    {
        $this->sim->authorize(SimAbility::RequestStock);
        $this->sim->assertInWorkspace($destination, $source);

        if (! $destination->isUnit()) {
            throw new BusinessRuleException('Permintaan barang diajukan oleh unit pemakai. Pilih lokasi unit (mis. IGD).');
        }

        if (! $source->isWarehouse()) {
            throw new BusinessRuleException('Barang hanya bisa diminta ke Gudang Farmasi atau Gudang Umum.');
        }

        $quantities = array_filter($quantities, fn (int $quantity) => $quantity !== 0);

        if ($quantities === []) {
            throw new BusinessRuleException('Isi jumlah minimal untuk satu barang.');
        }

        $items = SimItem::query()->stockable()->whereKey(array_keys($quantities))->get()->keyBy('id');

        foreach ($quantities as $itemId => $quantity) {
            $item = $items->get($itemId) ?? throw new BusinessRuleException('Barang tidak ditemukan.');

            if ($quantity < 0) {
                throw new BusinessRuleException("{$item->name}: jumlah tidak boleh negatif.");
            }

            if ($item->warehouse_id !== $source->id) {
                throw new BusinessRuleException("{$item->name} disimpan di {$item->warehouse->name}, bukan di {$source->name}. Buat permintaan terpisah ke gudang itu.");
            }

            if (! $item->is_active) {
                throw new BusinessRuleException("{$item->name} sudah tidak aktif dan tidak bisa diminta.");
            }
        }

        return DB::transaction(function () use ($destination, $source, $quantities, $notes): SimStockTransfer {
            $transfer = SimStockTransfer::query()->create([
                'sim_facility_id' => $destination->sim_facility_id ?? $source->sim_facility_id,
                'transfer_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'PMT'),
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'status' => StockTransferStatus::Submitted,
                'requested_at' => now(),
                'requested_by' => auth()->id(),
                'requester_sim_role' => $this->sim->current->role()?->value,
                'notes' => LogisticsRules::text($notes),
            ]);

            foreach ($quantities as $itemId => $quantity) {
                $transfer->lines()->create(['sim_item_id' => $itemId, 'requested_quantity' => $quantity]);
            }

            $this->sim->activity->log('stock_requested', "Mengajukan permintaan barang {$transfer->transfer_number} dari {$destination->name} ke {$source->name}", $transfer, [
                'lines' => count($quantities),
            ]);

            return $transfer;
        });
    }
}
