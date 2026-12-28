<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\StockHoldReason;
use App\Enums\StockHoldStatus;
use App\Enums\StockLocationType;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\Logistics\BatchData;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas lokasi menahan bets yang rusak, kedaluwarsa, atau ditarik pemasok (dokumen Bu Arum:
 * "Blokir pengeluaran stok rusak, kedaluwarsa, atau ditarik. Simpan nomor bets, penyebab, lokasi
 * tujuan"). Stoknya dipindah ke Area Karantina, sehingga tidak bisa dikirim atau dipakai lagi.
 */
class HoldStock
{
    public function __construct(private SimContext $sim, private StockLedger $ledger) {}

    public function handle(SimStockBatch $batch, int $quantity, StockHoldReason $reason, string $cause): SimStockHold
    {
        $this->sim->assertInWorkspace($batch);
        $source = $batch->location;
        LogisticsRules::authorizeAt($this->sim, $source);
        $cause = LogisticsRules::text($cause);

        if ($cause === null || mb_strlen($cause) < 5) {
            throw new BusinessRuleException('Tulis penyebab stok ditahan (minimal 5 karakter).');
        }

        if ($reason === StockHoldReason::Expired && ! $batch->isExpired()) {
            throw new BusinessRuleException("Bets {$batch->batch_number} belum kedaluwarsa"
                .($batch->expires_on ? " (kedaluwarsa {$batch->expires_on->translatedFormat('d M Y')})" : '').'. Pilih penyebab lain bila bets ini rusak atau ditarik.');
        }

        $quarantine = SimStockLocation::query()->where('type', StockLocationType::Quarantine->value)->orderBy('id')->first()
            ?? throw new BusinessRuleException('Area karantina belum ada di data induk lokasi stok.');

        return DB::transaction(function () use ($batch, $quantity, $reason, $cause, $source, $quarantine): SimStockHold {
            $batch = SimStockBatch::query()->with('item')->lockForUpdate()->findOrFail($batch->id);

            if ($quantity <= 0 || $quantity > $batch->quantity) {
                throw new BusinessRuleException("Jumlah yang ditahan harus antara 1 dan {$batch->quantity} (saldo bets {$batch->batch_number} di {$source->name}).");
            }

            $hold = SimStockHold::query()->create([
                'sim_facility_id' => $source->sim_facility_id,
                'hold_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'TTH'),
                'sim_item_id' => $batch->sim_item_id,
                'batch_number' => $batch->batch_number,
                'expires_on' => $batch->expires_on?->toDateString(),
                'source_location_id' => $source->id,
                'quarantine_location_id' => $quarantine->id,
                'quantity' => $quantity,
                'reason' => $reason,
                'cause' => $cause,
                'status' => StockHoldStatus::Held,
                'held_at' => now(),
                'held_by' => auth()->id(),
                'holder_sim_role' => $this->sim->current->role()?->value,
            ]);

            $reference = new StockReference(SimStockHold::REFERENCE, $hold->id, $hold->hold_number);
            $this->ledger->stockOut($batch, $quantity, StockMovementType::HoldOut, $reference, "{$reason->label()}: ke {$quarantine->name}");
            $in = $this->ledger->stockIn($batch->item, $quarantine, BatchData::fromBatch($batch), $quantity, StockMovementType::HoldIn, $reference, "{$reason->label()}: dari {$source->name}");
            $hold->update(['quarantine_batch_id' => $in->sim_stock_batch_id]);

            $this->sim->activity->log('stock_held', "Menahan {$batch->item->quantityLabel($quantity)} {$batch->item->name} bets {$batch->batch_number} dari {$source->name} ke {$quarantine->name}", $hold, [
                'reason' => $reason->value,
                'quantity' => $quantity,
            ], $cause);

            return $hold;
        });
    }
}
