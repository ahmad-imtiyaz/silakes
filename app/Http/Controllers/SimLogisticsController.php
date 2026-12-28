<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Enums\StockHoldStatus;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Logistics\InventoryDashboard;
use App\Livewire\Simulation\Logistics\ProcurementIndex;
use App\Livewire\Simulation\Logistics\StockCard;
use App\Models\Simulation\SimDemandProposal;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockOpname;
use App\Models\Simulation\SimStockTransfer;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\InventoryReport;
use App\Simulation\Logistics\InventoryReportExporter;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dokumen cetak U-05C: kartu stok, bukti penerimaan + sisa pesanan, bukti serah terima, usulan
 * kebutuhan, pesanan, berita acara opname, daftar stok tertahan, bukti retur/pemusnahan, dan laporan
 * persediaan bulanan (+ ekspor). Keluaran dokumen Bu Arum; semua memuat label DATA SIMULASI.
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

    /** Usulan kebutuhan (rencana kebutuhan) yang bisa dicetak sejak disusun. */
    public function plan(Request $request, SimWorkspace $workspace, int $plan): View
    {
        $this->enter($request, $workspace);

        $model = SimProcurementPlan::query()
            ->with(['lines' => fn ($q) => $q->join('sim_items', 'sim_items.id', '=', 'sim_procurement_plan_lines.sim_item_id')->orderBy('sim_items.code')->select('sim_procurement_plan_lines.*'), 'lines.item.warehouse', 'preparer:id,name', 'decider:id,name'])
            ->findOrFail($plan);

        return view('simulation.print.procurement-plan', [
            'plan' => $model,
            'lines' => $model->lines->filter(fn ($line) => $line->proposed_quantity > 0 || $line->calculated_quantity > 0)->values(),
            'proposals' => SimDemandProposal::query()->with(['location', 'item'])->whereDate('period', $model->period->toDateString())->orderBy('sim_stock_location_id')->get(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function order(Request $request, SimWorkspace $workspace, int $order): View
    {
        $this->enter($request, $workspace);

        return view('simulation.print.purchase-order', [
            'order' => SimPurchaseOrder::query()->with(['supplier', 'location', 'plan', 'lines.item', 'creator:id,name'])->findOrFail($order),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Berita acara stok opname (keluaran: "Berita acara dan koreksi stok"). */
    public function opname(Request $request, SimWorkspace $workspace, int $opname): View
    {
        $this->enter($request, $workspace);

        return view('simulation.print.stock-opname', [
            'opname' => SimStockOpname::query()->with(['location', 'lines.item', 'lines.batch', 'counter:id,name', 'decider:id,name'])->findOrFail($opname),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Daftar stok tertahan dan tindak lanjut. */
    public function holds(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);

        return view('simulation.print.stock-holds', [
            'holds' => SimStockHold::query()->with(['item', 'source', 'supplier'])->orderBy('held_at')->orderBy('id')->get(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Bukti retur (RTR-) atau pemusnahan (MUS-). */
    public function hold(Request $request, SimWorkspace $workspace, int $hold): View
    {
        $this->enter($request, $workspace);

        $model = SimStockHold::query()->with(['item', 'source', 'quarantine', 'supplier', 'holder:id,name', 'disposalRequester:id,name', 'decider:id,name', 'followUpUser:id,name'])->findOrFail($hold);
        abort_unless(in_array($model->status, [StockHoldStatus::Returned, StockHoldStatus::Disposed], true), 404, 'Bukti tersedia setelah stok diretur atau dimusnahkan.');

        return view('simulation.print.stock-hold', [
            'hold' => $model,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function monthly(Request $request, SimWorkspace $workspace, InventoryReport $report): View
    {
        $this->enterDashboard($request, $workspace);
        [$month, $location, $locationIds] = $this->monthlyFilters($request);

        return view('simulation.print.inventory-monthly', [
            'month' => $month,
            'location' => $location,
            'rows' => $report->monthly($month, $locationIds),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function monthlyExport(Request $request, SimWorkspace $workspace, string $format, InventoryReport $report): Response
    {
        $this->enterDashboard($request, $workspace);
        [$month, $location, $locationIds] = $this->monthlyFilters($request);

        $lines = InventoryReportExporter::lines($month, $location, $report->monthly($month, $locationIds));
        $name = 'laporan-persediaan-'.$month->format('Y-m').($location ? '-'.Str::slug($location->code) : '').'-'.now()->format('Ymd-His');

        return $format === 'csv'
            ? ReportExporter::csvResponse($lines, "{$name}.csv")
            : ReportExporter::xlsxResponse($lines, "{$name}.xlsx", 'Laporan persediaan', InventoryReportExporter::HEADER_INDEX);
    }

    /**
     * @return array{0: CarbonImmutable, 1: ?SimStockLocation, 2: list<int>|null}
     */
    private function monthlyFilters(Request $request): array
    {
        $month = ProcurementIndex::parseMonth((string) $request->query('bulan', '')) ?? now()->toImmutable()->startOfMonth();
        [$location, $locationIds] = InventoryDashboard::reportLocation((string) $request->query('lokasi', ''));

        return [$month, $location, $locationIds];
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $this->enterWorkspace($request, $workspace);
        abort_unless(LogisticsAccess::canOpen(), 403, 'Dokumen logistik hanya untuk peran logistik (U-05C).');
    }

    private function enterDashboard(Request $request, SimWorkspace $workspace): void
    {
        $this->enterWorkspace($request, $workspace);
        abort_unless(LogisticsAccess::canOpenDashboard(), 403, 'Laporan persediaan untuk peran logistik, Bagian Keuangan, dan Pimpinan.');
    }

    private function enterWorkspace(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
    }
}
