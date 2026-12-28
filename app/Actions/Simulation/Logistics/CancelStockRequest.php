<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockTransfer;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Unit pemakai membatalkan permintaan yang belum dikirim gudang, dengan alasan.
 */
class CancelStockRequest
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimStockTransfer $transfer, string $reason): SimStockTransfer
    {
        $this->sim->authorize(SimAbility::RequestStock);
        $this->sim->assertInWorkspace($transfer);

        $reason = LogisticsRules::text($reason) ?? throw new BusinessRuleException('Tulis alasan pembatalan.');

        return DB::transaction(function () use ($transfer, $reason): SimStockTransfer {
            $transfer = SimStockTransfer::query()->lockForUpdate()->findOrFail($transfer->id);

            if (! in_array($transfer->status, [StockTransferStatus::Submitted, StockTransferStatus::Approved], true)) {
                throw new BusinessRuleException("Permintaan {$transfer->transfer_number} berstatus {$transfer->status->label()}, jadi tidak bisa dibatalkan.");
            }

            $transfer->update([
                'status' => StockTransferStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            $this->sim->activity->log('stock_request_cancelled', "Membatalkan permintaan barang {$transfer->transfer_number}", $transfer, reason: $reason);

            return $transfer;
        });
    }
}
