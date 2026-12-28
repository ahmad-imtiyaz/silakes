<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockTransfer;
use App\Simulation\Logistics\BatchData;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Unit pemakai menerima kiriman gudang (dokumen Bu Arum: "tambah saldo tujuan saat diterima").
 * Kiriman diterima utuh, dengan bets yang sama seperti yang dikirim gudang.
 */
class ReceiveStockTransfer
{
    public function __construct(private SimContext $sim, private StockLedger $ledger) {}

    public function handle(SimStockTransfer $transfer, ?string $note = null): SimStockTransfer
    {
        $this->sim->assertInWorkspace($transfer);
        LogisticsRules::authorizeAt($this->sim, $transfer->destination);

        return DB::transaction(function () use ($transfer, $note): SimStockTransfer {
            $transfer = SimStockTransfer::query()->with(['source', 'destination', 'shipments.batch', 'shipments.item'])->lockForUpdate()->findOrFail($transfer->id);

            if ($transfer->status !== StockTransferStatus::InTransit) {
                throw new BusinessRuleException("Permintaan {$transfer->transfer_number} berstatus {$transfer->status->label()}; hanya kiriman yang sedang dalam perjalanan yang bisa diterima.");
            }

            $reference = new StockReference(SimStockTransfer::REFERENCE, $transfer->id, $transfer->transfer_number);

            foreach ($transfer->shipments as $shipment) {
                $this->ledger->stockIn(
                    $shipment->item,
                    $transfer->destination,
                    BatchData::fromBatch($shipment->batch),
                    -$shipment->quantity,
                    StockMovementType::TransferIn,
                    $reference,
                    "Dari {$transfer->source->name}",
                );
            }

            $transfer->update([
                'status' => StockTransferStatus::Received,
                'received_at' => now(),
                'received_by' => auth()->id(),
                'receive_note' => LogisticsRules::text($note),
            ]);

            $this->sim->activity->log('stock_transfer_received', "Menerima kiriman {$transfer->transfer_number} di {$transfer->destination->name}", $transfer, [
                'quantity' => -(int) $transfer->shipments->sum('quantity'),
            ]);

            return $transfer;
        });
    }
}
