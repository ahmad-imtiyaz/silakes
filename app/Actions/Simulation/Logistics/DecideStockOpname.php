<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\StockMovementType;
use App\Enums\StockOpnameStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockOpname;
use App\Simulation\Logistics\BatchData;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\Logistics\StockReference;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan memutuskan hasil opname. Bila disetujui, setiap selisih menjadi baris
 * "Koreksi opname" di kartu stok dan saldo setelah koreksi = hitungan fisik (dokumen Bu Arum:
 * "Simpan ... persetujuan koreksi, dan saldo setelah koreksi"). Saldo lama tidak diubah langsung.
 */
class DecideStockOpname
{
    public function __construct(private SimContext $sim, private StockLedger $ledger) {}

    public function approve(SimStockOpname $opname, ?string $note = null): SimStockOpname
    {
        $this->guard($opname);

        return DB::transaction(function () use ($opname, $note): SimStockOpname {
            $opname = $this->lockSubmitted($opname);
            $reference = new StockReference(SimStockOpname::REFERENCE, $opname->id, $opname->opname_number);
            $corrections = 0;
            $net = 0;

            foreach ($opname->lines as $line) {
                $batch = SimStockBatch::query()->lockForUpdate()->findOrFail($line->sim_stock_batch_id);

                if ($batch->quantity !== $line->system_quantity) {
                    throw new BusinessRuleException("Saldo sistem {$line->item->name} bets {$batch->batch_number} berubah dari {$line->system_quantity} menjadi {$batch->quantity} sejak opname dibuat (ada transaksi baru). Tolak opname ini, lalu buat opname baru.");
                }

                $difference = (int) $line->difference();

                if ($difference > 0) {
                    $this->ledger->stockIn($line->item, $opname->location, BatchData::fromBatch($batch), $difference, StockMovementType::Adjustment, $reference, $line->difference_reason);
                } elseif ($difference < 0) {
                    $this->ledger->stockOut($batch, -$difference, StockMovementType::Adjustment, $reference, $line->difference_reason);
                }

                if ($difference !== 0) {
                    $corrections++;
                    $net += $difference;
                }

                $line->update(['quantity_after' => $line->physical_quantity]);
            }

            $note = LogisticsRules::text($note);
            $opname->update(['status' => StockOpnameStatus::Approved, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $note]);

            $this->sim->activity->log('stock_opname_approved', "Menyetujui koreksi stok opname {$opname->opname_number} di {$opname->location->name}", $opname, [
                'corrections' => $corrections,
                'net_difference' => $net,
            ], $note);

            return $opname;
        });
    }

    public function reject(SimStockOpname $opname, string $reason): SimStockOpname
    {
        $this->guard($opname);
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan penolakan (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($opname, $reason): SimStockOpname {
            $opname = $this->lockSubmitted($opname);
            $opname->update(['status' => StockOpnameStatus::Rejected, 'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $reason]);

            $this->sim->activity->log('stock_opname_rejected', "Menolak hasil stok opname {$opname->opname_number} di {$opname->location->name}", $opname, [], $reason);

            return $opname;
        });
    }

    private function guard(SimStockOpname $opname): void
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($opname);
    }

    private function lockSubmitted(SimStockOpname $opname): SimStockOpname
    {
        $opname = SimStockOpname::query()->with(['lines.item', 'location'])->lockForUpdate()->findOrFail($opname->id);

        if ($opname->status !== StockOpnameStatus::Submitted) {
            throw new BusinessRuleException("Opname {$opname->opname_number} berstatus {$opname->status->label()}; hanya opname yang diajukan yang bisa diputuskan.");
        }

        return $opname;
    }
}
