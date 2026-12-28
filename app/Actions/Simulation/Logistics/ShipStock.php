<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockTransfer;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Gudang mengirim permintaan yang sudah disetujui (dokumen Bu Arum: "Kurangi saldo sumber saat
 * dikirim, lacak barang dalam perjalanan"). Bets dipilih otomatis: FEFO, lalu FIFO.
 * Barang yang dikirim tidak dihitung di saldo gudang maupun unit sampai unit menerimanya.
 */
class ShipStock
{
    public function __construct(private SimContext $sim, private StockLedger $ledger) {}

    /**
     * @param  array<int, int>  $quantities  id baris => jumlah dikirim; baris yang tidak disebut dikirim sebesar jumlah disetujui
     */
    public function handle(SimStockTransfer $transfer, array $quantities = [], ?string $note = null): SimStockTransfer
    {
        $this->sim->assertInWorkspace($transfer);
        LogisticsRules::authorizeAt($this->sim, $transfer->source);

        return DB::transaction(function () use ($transfer, $quantities, $note): SimStockTransfer {
            $transfer = SimStockTransfer::query()->with(['lines.item', 'source', 'destination'])->lockForUpdate()->findOrFail($transfer->id);

            if ($transfer->status !== StockTransferStatus::Approved) {
                throw new BusinessRuleException($transfer->status === StockTransferStatus::Submitted
                    ? "Permintaan {$transfer->transfer_number} belum disetujui Pemberi Persetujuan."
                    : "Permintaan {$transfer->transfer_number} berstatus {$transfer->status->label()}, jadi tidak bisa dikirim.");
            }

            $note = LogisticsRules::text($note);
            $reduced = false;
            $total = 0;

            foreach ($transfer->lines as $line) {
                $approved = (int) $line->approved_quantity;
                $quantity = $quantities[$line->id] ?? $approved;

                if ($quantity < 0 || $quantity > $approved) {
                    throw new BusinessRuleException("{$line->item->name}: jumlah dikirim harus antara 0 dan {$approved} (jumlah disetujui).");
                }

                $reduced = $reduced || $quantity < $approved;
                $total += $quantity;
                $line->shipped_quantity = $quantity;
            }

            if ($total === 0) {
                throw new BusinessRuleException('Isi jumlah yang dikirim, minimal untuk satu barang.');
            }

            if ($reduced && $note === null) {
                throw new BusinessRuleException('Tulis alasan karena jumlah yang dikirim lebih kecil dari jumlah disetujui.');
            }

            $reference = new StockReference(SimStockTransfer::REFERENCE, $transfer->id, $transfer->transfer_number);

            foreach ($transfer->lines as $line) {
                if ($line->shipped_quantity === 0) {
                    $line->save();

                    continue;
                }

                foreach ($this->ledger->allocate($line->item, $transfer->source, $line->shipped_quantity) as $pick) {
                    $this->ledger->stockOut($pick['batch'], $pick['quantity'], StockMovementType::TransferOut, $reference, "Ke {$transfer->destination->name}");
                }

                $line->save();
            }

            $transfer->update([
                'status' => StockTransferStatus::InTransit,
                'shipped_at' => now(),
                'shipped_by' => auth()->id(),
                'ship_note' => $note,
            ]);

            $this->sim->activity->log('stock_shipped', "Mengirim barang {$transfer->transfer_number} ke {$transfer->destination->name}", $transfer, [
                'quantity' => $total,
                'reduced' => $reduced,
            ], $note);

            return $transfer;
        });
    }
}
