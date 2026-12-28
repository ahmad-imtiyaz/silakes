<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Logistics\StockCard;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransfer;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dokumen cetak U-05C: kartu stok, bukti penerimaan + sisa pesanan, bukti serah terima
 * (keluaran dokumen Bu Arum). Semua memuat label DATA SIMULASI lewat <x-sim.print>.
 */
class SimLogisticsController
{
    public function card(Request $request, SimWorkspace $workspace, int $item): View
    {
        $this->enter($request, $workspace);

        $model = SimItem::query()->with('warehouse')->findOrFail($item);
        $location = StockCard::resolveLocation($model, (string) $request->query('lokasi', ''));

        return view('simulation.print.stock-card', [
            'item' => $model,
            'location' => $location,
            'batches' => SimStockBatch::query()->where('sim_item_id', $model->id)->where('sim_stock_location_id', $location->id)
                ->where('quantity', '>', 0)->orderByRaw('case when expires_on is null then 1 else 0 end')->orderBy('expires_on')->orderBy('received_at')->get(),
            'movements' => SimStockMovement::query()->with(['batch:id,batch_number', 'user:id,name'])
                ->where('sim_item_id', $model->id)->where('sim_stock_location_id', $location->id)
                ->orderBy('moved_at')->orderBy('id')->get(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function receipt(Request $request, SimWorkspace $workspace, int $receipt): View
    {
        $this->enter($request, $workspace);

        $model = SimGoodsReceipt::query()->with(['order.supplier', 'order.lines.item', 'location', 'lines.item', 'receiver:id,name'])->findOrFail($receipt);

        // Sisa pesanan per baris setelah bukti ini (bukti yang lebih baru tidak ikut dihitung).
        $acceptedUntilNow = SimGoodsReceiptLine::query()
            ->whereHas('receipt', fn ($q) => $q->where('sim_purchase_order_id', $model->sim_purchase_order_id)->where('id', '<=', $model->id))
            ->selectRaw('sim_purchase_order_line_id, sum(accepted_quantity) as total')
            ->groupBy('sim_purchase_order_line_id')
            ->pluck('total', 'sim_purchase_order_line_id');

        return view('simulation.print.goods-receipt', [
            'receipt' => $model,
            'acceptedUntilNow' => $acceptedUntilNow->map(fn ($total) => (int) $total)->all(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function transfer(Request $request, SimWorkspace $workspace, int $transfer): View
    {
        $this->enter($request, $workspace);

        $model = SimStockTransfer::query()->with(['source', 'destination', 'lines.item', 'requester:id,name', 'decider:id,name', 'shipper:id,name', 'receiver:id,name'])->findOrFail($transfer);
        abort_unless(in_array($model->status, [StockTransferStatus::InTransit, StockTransferStatus::Received], true), 404, 'Bukti serah terima tersedia setelah barang dikirim.');

        return view('simulation.print.stock-transfer', [
            'transfer' => $model,
            'shipments' => SimStockMovement::query()->with(['batch', 'item'])
                ->where('reference_type', SimStockTransfer::REFERENCE)
                ->where('reference_id', $model->id)
                ->where('type', StockMovementType::TransferOut->value)
                ->orderBy('id')
                ->get(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(LogisticsAccess::canOpen(), 403, 'Dokumen logistik hanya untuk peran logistik (U-05C).');
    }
}
