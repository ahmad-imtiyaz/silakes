<?php

namespace App\Livewire\Simulation\Logistics;

use App\Enums\PurchaseOrderStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Penerimaan barang": pesanan yang menunggu barang datang dan daftar bukti penerimaan
 * (keluaran dokumen Bu Arum: "Bukti penerimaan dan sisa pesanan").
 */
class ReceiptIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Url(as: 'semua')]
    public bool $showAllOrders = false;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function render(): View
    {
        $orders = SimPurchaseOrder::query()
            ->with(['supplier', 'location', 'lines.item'])
            ->when(! $this->showAllOrders, fn ($q) => $q->whereIn('status', [PurchaseOrderStatus::Ordered->value, PurchaseOrderStatus::Partial->value]))
            ->orderBy('ordered_at')
            ->orderBy('id')
            ->get();

        $receipts = SimGoodsReceipt::query()
            ->with(['order.supplier', 'location', 'receiver:id,name'])
            ->withSum('lines as accepted_total', 'accepted_quantity')
            ->withSum('lines as rejected_total', 'rejected_quantity')
            ->withCount('lines')
            ->latest('received_at')
            ->latest('id')
            ->paginate(15);

        return $this->simView('livewire.simulation.logistics.receipt-index', 'Penerimaan', [
            'orders' => $orders,
            'receipts' => $receipts,
        ]);
    }
}
