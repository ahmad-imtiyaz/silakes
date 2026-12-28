<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPurchaseOrder;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Pengadaan menutup pesanan yang sisanya tidak akan dikirim pemasok (tambahan rancangan 11:
 * supaya status pemenuhan pesanan bisa selesai walau tidak dikirim penuh). Alasan wajib.
 */
class ClosePurchaseOrder
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimPurchaseOrder $order, string $reason): SimPurchaseOrder
    {
        $this->sim->authorize(SimAbility::ManageProcurement);
        $this->sim->assertInWorkspace($order);
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan menutup pesanan (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($order, $reason): SimPurchaseOrder {
            $order = SimPurchaseOrder::query()->with('lines')->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->isOpen()) {
                throw new BusinessRuleException("Pesanan {$order->po_number} berstatus {$order->status->label()}, jadi tidak perlu ditutup.");
            }

            $remaining = (int) $order->lines->sum(fn ($line) => $line->remaining());
            $order->update(['status' => PurchaseOrderStatus::Closed, 'closed_at' => now(), 'close_reason' => $reason]);

            $this->sim->activity->log('purchase_order_closed', "Menutup pesanan {$order->po_number} dengan sisa {$remaining} yang tidak dikirim", $order, [
                'remaining' => $remaining,
            ], $reason);

            return $order;
        });
    }
}
