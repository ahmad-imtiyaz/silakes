<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\StockHoldStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimSupplier;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tindak lanjut stok tertahan (dokumen Bu Arum: "Simpan ... bukti retur atau pemusnahan"):
 * - retur ke pemasok oleh petugas gudang sesuai kategori barang (bukti RTR-);
 * - pemusnahan diajukan petugas gudang lalu diputuskan Pemberi Persetujuan (bukti MUS-).
 * Keduanya mengeluarkan stok dari Area Karantina lewat kartu stok.
 */
class ResolveStockHold
{
    public function __construct(private SimContext $sim, private StockLedger $ledger) {}

    public function returnToSupplier(SimStockHold $hold, SimSupplier $supplier, ?string $note = null): SimStockHold
    {
        $this->authorizeWarehouse($hold);
        $this->sim->assertInWorkspace($supplier);

        return DB::transaction(function () use ($hold, $supplier, $note): SimStockHold {
            $hold = $this->lock($hold, StockHoldStatus::Held);
            $number = $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'RTR');
            $note = LogisticsRules::text($note);

            $this->ledger->stockOut($hold->quarantineBatch, $hold->quantity, StockMovementType::Return, $this->reference($hold, $number), $note ?? "Retur ke {$supplier->name}");

            $hold->update([
                'status' => StockHoldStatus::Returned,
                'sim_supplier_id' => $supplier->id,
                'follow_up_number' => $number,
                'follow_up_at' => now(),
                'follow_up_by' => auth()->id(),
                'follow_up_note' => $note,
            ]);

            $this->sim->activity->log('stock_returned', "Meretur {$hold->item->quantityLabel($hold->quantity)} {$hold->item->name} bets {$hold->batch_number} ke {$supplier->name} ({$number})", $hold, [
                'quantity' => $hold->quantity,
            ], $note);

            return $hold;
        });
    }

    public function requestDisposal(SimStockHold $hold, string $note): SimStockHold
    {
        $this->authorizeWarehouse($hold);
        $note = LogisticsRules::text($note);

        if ($note === null || mb_strlen($note) < 5) {
            throw new BusinessRuleException('Tulis alasan dan cara pemusnahan yang diusulkan (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($hold, $note): SimStockHold {
            $hold = $this->lock($hold, StockHoldStatus::Held);
            $hold->update([
                'status' => StockHoldStatus::DisposalRequested,
                'disposal_requested_at' => now(),
                'disposal_requested_by' => auth()->id(),
                'disposal_request_note' => $note,
                'decided_at' => null,
                'decided_by' => null,
                'decision_note' => null,
            ]);

            $this->sim->activity->log('stock_disposal_requested', "Mengajukan pemusnahan {$hold->item->name} bets {$hold->batch_number} ({$hold->hold_number})", $hold, [
                'quantity' => $hold->quantity,
            ], $note);

            return $hold;
        });
    }

    public function approveDisposal(SimStockHold $hold, ?string $note = null): SimStockHold
    {
        $this->authorizeApprover($hold);

        return DB::transaction(function () use ($hold, $note): SimStockHold {
            $hold = $this->lock($hold, StockHoldStatus::DisposalRequested);
            $number = $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'MUS');
            $note = LogisticsRules::text($note);

            $this->ledger->stockOut($hold->quarantineBatch, $hold->quantity, StockMovementType::Disposal, $this->reference($hold, $number), $hold->disposal_request_note);

            $hold->update([
                'status' => StockHoldStatus::Disposed,
                'decided_at' => now(),
                'decided_by' => auth()->id(),
                'decision_note' => $note,
                'follow_up_number' => $number,
                'follow_up_at' => now(),
                'follow_up_by' => auth()->id(),
                'follow_up_note' => $hold->disposal_request_note,
            ]);

            $this->sim->activity->log('stock_disposed', "Menyetujui pemusnahan {$hold->item->quantityLabel($hold->quantity)} {$hold->item->name} bets {$hold->batch_number} ({$number})", $hold, [
                'quantity' => $hold->quantity,
            ], $note);

            return $hold;
        });
    }

    public function rejectDisposal(SimStockHold $hold, string $reason): SimStockHold
    {
        $this->authorizeApprover($hold);
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan penolakan (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($hold, $reason): SimStockHold {
            $hold = $this->lock($hold, StockHoldStatus::DisposalRequested);
            $hold->update(['status' => StockHoldStatus::Held, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $reason]);

            $this->sim->activity->log('stock_disposal_rejected', "Menolak pemusnahan {$hold->item->name} bets {$hold->batch_number} ({$hold->hold_number})", $hold, [], $reason);

            return $hold;
        });
    }

    /** Retur dan pengajuan pemusnahan oleh petugas gudang sesuai kategori barang. */
    private function authorizeWarehouse(SimStockHold $hold): void
    {
        $this->sim->assertInWorkspace($hold);
        $this->sim->authorize($hold->item->category->warehouseCategory()->ability());
    }

    private function authorizeApprover(SimStockHold $hold): void
    {
        $this->sim->assertInWorkspace($hold);
        $this->sim->authorize(SimAbility::ApproveLogistics);
    }

    private function lock(SimStockHold $hold, StockHoldStatus $expected): SimStockHold
    {
        $hold = SimStockHold::query()->with(['item', 'quarantineBatch'])->lockForUpdate()->findOrFail($hold->id);

        if ($hold->status !== $expected) {
            throw new BusinessRuleException("Stok tertahan {$hold->hold_number} berstatus {$hold->status->label()}, jadi langkah ini tidak bisa dilakukan.");
        }

        if ($hold->quarantineBatch === null) {
            throw new BusinessRuleException("Bets karantina untuk {$hold->hold_number} tidak ditemukan.");
        }

        return $hold;
    }

    private function reference(SimStockHold $hold, string $number): StockReference
    {
        return new StockReference(SimStockHold::REFERENCE, $hold->id, $number);
    }
}
