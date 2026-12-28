<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockTransfer;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan menyetujui (jumlah boleh lebih kecil, dengan alasan) atau menolak
 * permintaan barang unit (keputusan user 28 Des 2026: semua persetujuan U-05C oleh satu peran).
 */
class DecideStockRequest
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<int, int>  $approved  id baris permintaan => jumlah disetujui; baris yang tidak disebut disetujui penuh
     */
    public function approve(SimStockTransfer $transfer, array $approved = [], ?string $note = null): SimStockTransfer
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($transfer);

        return DB::transaction(function () use ($transfer, $approved, $note): SimStockTransfer {
            $transfer = $this->locked($transfer);
            $note = LogisticsRules::text($note);
            $reduced = false;
            $total = 0;

            foreach ($transfer->lines as $line) {
                $quantity = $approved[$line->id] ?? $line->requested_quantity;

                if ($quantity < 0 || $quantity > $line->requested_quantity) {
                    throw new BusinessRuleException("{$line->item->name}: jumlah disetujui harus antara 0 dan {$line->requested_quantity}.");
                }

                $reduced = $reduced || $quantity < $line->requested_quantity;
                $total += $quantity;
                $line->approved_quantity = $quantity;
            }

            if ($total === 0) {
                throw new BusinessRuleException('Tidak ada jumlah yang disetujui. Bila memang tidak disetujui, tolak permintaan ini dengan alasan.');
            }

            if ($reduced && $note === null) {
                throw new BusinessRuleException('Tulis alasan karena jumlah yang disetujui lebih kecil dari permintaan.');
            }

            $transfer->lines->each->save();
            $transfer->update([
                'status' => StockTransferStatus::Approved,
                'decided_at' => now(),
                'decided_by' => auth()->id(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log('stock_request_approved', "Menyetujui permintaan barang {$transfer->transfer_number}", $transfer, ['reduced' => $reduced], $note);

            return $transfer;
        });
    }

    public function reject(SimStockTransfer $transfer, string $reason): SimStockTransfer
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($transfer);

        $reason = LogisticsRules::text($reason) ?? throw new BusinessRuleException('Tulis alasan penolakan.');

        return DB::transaction(function () use ($transfer, $reason): SimStockTransfer {
            $transfer = $this->locked($transfer);
            $transfer->update([
                'status' => StockTransferStatus::Rejected,
                'decided_at' => now(),
                'decided_by' => auth()->id(),
                'decision_note' => $reason,
            ]);

            $this->sim->activity->log('stock_request_rejected', "Menolak permintaan barang {$transfer->transfer_number}", $transfer, reason: $reason);

            return $transfer;
        });
    }

    private function locked(SimStockTransfer $transfer): SimStockTransfer
    {
        $transfer = SimStockTransfer::query()->with('lines.item')->lockForUpdate()->findOrFail($transfer->id);

        if ($transfer->status !== StockTransferStatus::Submitted) {
            throw new BusinessRuleException("Permintaan {$transfer->transfer_number} berstatus {$transfer->status->label()}, jadi tidak bisa diputuskan lagi.");
        }

        return $transfer;
    }
}
