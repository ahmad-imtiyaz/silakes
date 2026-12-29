<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ProcurementPlanStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplier;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Pengadaan membuat pesanan ke satu pemasok dari rencana kebutuhan atau usulan pemesanan ulang
 * yang sudah disetujui (dokumen Bu Arum: "Catat persetujuan, pesanan, kuantitas, harga, dan status pemenuhan").
 * Satu pesanan = satu pemasok + satu gudang tujuan; jumlahnya tidak boleh melebihi sisa rencana.
 *
 * Tanggal janji datang (Tahap 3, bahan ketepatan waktu evaluasi pemasok) bawaannya = hari ini + waktu tunggu pemasok.
 */
class CreatePurchaseOrder
{
    public function __construct(private SimContext $sim, private ProcurementPlanner $planner) {}

    /**
     * @param  array<int, array{quantity: int, unit_price: float|int|string}>  $lines  id barang => jumlah (satuan dasar) dan harga satuan
     */
    public function handle(SimProcurementPlan $plan, SimSupplier $supplier, array $lines, ?string $notes = null, ?CarbonInterface $expectedAt = null): SimPurchaseOrder
    {
        $today = CarbonImmutable::today();
        $expectedAt = $expectedAt === null ? $today->addDays($supplier->lead_time_days) : CarbonImmutable::instance($expectedAt)->startOfDay();

        if ($expectedAt->lt($today) || $expectedAt->gt($today->addYear())) {
            throw new BusinessRuleException('Tanggal janji datang harus antara hari ini dan satu tahun ke depan.');
        }

        $this->sim->authorize(SimAbility::ManageProcurement);
        $this->sim->assertInWorkspace($plan, $supplier);

        if ($supplier->trashed()) {
            throw new BusinessRuleException("Pemasok {$supplier->name} sudah dihapus dan tidak bisa dipesani.");
        }

        return DB::transaction(function () use ($plan, $supplier, $lines, $notes, $expectedAt): SimPurchaseOrder {
            $plan = SimProcurementPlan::query()->with('lines.item.warehouse')->lockForUpdate()->findOrFail($plan->id);

            if ($plan->status !== ProcurementPlanStatus::Approved) {
                throw new BusinessRuleException("Pesanan dibuat dari {$plan->kind->label()} yang sudah disetujui. {$plan->plan_number} berstatus {$plan->status->label()}.");
            }

            $lines = array_filter($lines, fn (array $line) => (int) $line['quantity'] !== 0);

            if ($lines === []) {
                throw new BusinessRuleException('Isi jumlah pesanan minimal untuk satu barang.');
            }

            $planLines = $plan->lines->keyBy('sim_item_id');
            $ordered = $this->planner->orderedQuantities($plan);
            $warehouse = null;
            $rows = [];

            foreach ($lines as $itemId => $line) {
                $planLine = $planLines->get($itemId) ?? throw new BusinessRuleException('Barang yang dipesan tidak ada di rencana kebutuhan ini.');
                $item = $planLine->item;
                $quantity = (int) $line['quantity'];
                $price = round((float) $line['unit_price'], 2);
                $remaining = $planLine->proposed_quantity - ($ordered[$itemId] ?? 0);

                if ($quantity < 0 || $quantity > $remaining) {
                    throw new BusinessRuleException("{$item->name}: jumlah pesanan harus antara 1 dan {$remaining} (sisa rencana yang belum dipesan).");
                }

                if ($price < 0) {
                    throw new BusinessRuleException("{$item->name}: harga satuan tidak boleh negatif.");
                }

                if ($warehouse !== null && $warehouse->id !== $item->warehouse_id) {
                    throw new BusinessRuleException("Satu pesanan hanya untuk satu gudang tujuan. {$item->name} disimpan di {$item->warehouse->name}, jadi buat pesanan terpisah.");
                }

                $warehouse = $item->warehouse;
                $rows[] = ['sim_item_id' => $itemId, 'quantity' => $quantity, 'unit_price' => $price, 'received_quantity' => 0];
            }

            $order = SimPurchaseOrder::query()->create([
                'sim_facility_id' => $warehouse->sim_facility_id ?? $plan->sim_facility_id,
                'po_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'PO'),
                'sim_supplier_id' => $supplier->id,
                'sim_procurement_plan_id' => $plan->id,
                'sim_stock_location_id' => $warehouse->id,
                'status' => PurchaseOrderStatus::Ordered,
                'ordered_at' => now(),
                'expected_at' => $expectedAt->toDateString(),
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
                'notes' => LogisticsRules::text($notes),
            ]);

            foreach ($rows as $row) {
                $order->lines()->create($row);
            }

            $order->load('lines');
            $this->sim->activity->log('purchase_order_created', "Membuat pesanan {$order->po_number} ke {$supplier->name} dari rencana {$plan->plan_number}", $order, [
                'lines' => count($rows),
                'total' => $order->total(),
            ]);

            return $order;
        });
    }
}
