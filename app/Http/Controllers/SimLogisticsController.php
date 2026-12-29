<?php

namespace App\Http\Controllers;

use App\Enums\AssetDisposalStatus;
use App\Enums\ItemCategory;
use App\Enums\SimRole;
use App\Enums\StockHoldStatus;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Logistics\AssetIndex;
use App\Livewire\Simulation\Logistics\InventoryDashboard;
use App\Livewire\Simulation\Logistics\ProcurementIndex;
use App\Livewire\Simulation\Logistics\StockCard;
use App\Livewire\Simulation\Logistics\SupplierEvaluationShow;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Models\Simulation\SimAssetMovement;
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
use App\Models\Simulation\SimSupplierEvaluation;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\AssetReports;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\Logistics\InventoryReport;
use App\Simulation\Logistics\InventoryReportExporter;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\SupplierEvaluationSettings;
use App\Simulation\Logistics\TemperatureMonitor;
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
 * Tahap 3 (rancangan 18): lembar evaluasi pemasok, label kode batang barang/bets/aset, kartu suhu, laporan
 * penyimpangan suhu, berita acara serah terima & penghapusan aset, dan daftar penyusutan (+ ekspor).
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

        $model = SimGoodsReceipt::query()->with(['order.supplier', 'order.lines.item', 'location', 'lines.item', 'lines.assets', 'receiver:id,name'])->findOrFail($receipt);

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

    /** Lembar evaluasi pemasok (Tahap 3). */
    public function supplierEvaluation(Request $request, SimWorkspace $workspace, int $evaluation): View
    {
        $this->enter($request, $workspace);

        $model = SimSupplierEvaluation::query()->with(['supplier', 'preparer:id,name', 'decider:id,name'])->findOrFail($evaluation);

        return view('simulation.print.supplier-evaluation', [
            'evaluation' => $model,
            'settings' => SupplierEvaluationSettings::for($workspace),
            'recalls' => SupplierEvaluationShow::recallsInPeriod($workspace, $model),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Label kode batang barang (isi = kode barang). Saringan: ?barang=id, ?kategori=. */
    public function itemLabels(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);
        $category = ItemCategory::tryFrom((string) $request->query('kategori', ''));

        $items = SimItem::query()->with('warehouse')
            ->stockable()
            ->where('is_active', true)
            ->when($request->integer('barang') > 0, fn ($q) => $q->whereKey($request->integer('barang')))
            ->when($category, fn ($q, ItemCategory $category) => $q->where('category', $category->value))
            ->orderBy('code')
            ->get();

        return view('simulation.print.labels', [
            'title' => 'Label Barang',
            'description' => 'Kode batang Code 128 berisi kode barang.'.($category ? ' Kategori '.$category->label().'.' : ''),
            'labels' => $items->map(fn (SimItem $item) => [
                'code' => $item->barcode(),
                'tag' => $item->base_unit,
                'title' => $item->name,
                'lines' => array_values(array_filter([$item->warehouse?->name, $item->rack ? 'Rak '.$item->rack : null])),
            ])->all(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Label kode batang bets bersaldo (isi = kode barang/nomor bets). Saringan: ?lokasi=id, ?barang=id, ?bets=. */
    public function batchLabels(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);
        $location = $request->integer('lokasi') > 0 ? SimStockLocation::query()->find($request->integer('lokasi')) : null;

        $batches = SimStockBatch::query()->with(['item', 'location'])
            ->where('quantity', '>', 0)
            ->when($location, fn ($q, SimStockLocation $location) => $q->where('sim_stock_location_id', $location->id))
            ->when($request->integer('barang') > 0, fn ($q) => $q->where('sim_item_id', $request->integer('barang')))
            ->when((string) $request->query('bets', '') !== '', fn ($q) => $q->where('batch_number', (string) $request->query('bets')))
            ->orderBy('sim_stock_location_id')
            ->orderBy('sim_item_id')
            ->orderByRaw('case when expires_on is null then 1 else 0 end')
            ->orderBy('expires_on')
            ->get();

        return view('simulation.print.labels', [
            'title' => 'Label Bets',
            'description' => 'Kode batang Code 128 berisi kode barang/nomor bets, untuk bets yang masih bersaldo.'.($location ? ' Lokasi '.$location->name.'.' : ''),
            'labels' => $batches->map(fn (SimStockBatch $batch) => [
                'code' => $batch->barcode(),
                'tag' => $batch->location->code,
                'title' => $batch->item->name,
                'lines' => ['Bets '.$batch->batch_number, $batch->expires_on ? 'Kedaluwarsa '.$batch->expires_on->translatedFormat('d M Y') : 'Tanpa kedaluwarsa'],
            ])->all(),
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

    /** Kartu suhu bulanan satu titik pantau (Tahap 3, rancangan 18 bagian D). Saringan: ?bulan=Y-m. */
    public function temperatureCard(Request $request, SimWorkspace $workspace, int $point, TemperatureMonitor $monitor): View
    {
        $this->enter($request, $workspace);

        $model = SimTemperaturePoint::query()->with(['location', 'asset'])->findOrFail($point);
        $month = ProcurementIndex::parseMonth((string) $request->query('bulan', '')) ?? now()->toImmutable()->startOfMonth();

        return view('simulation.print.temperature-card', [
            'point' => $model,
            'month' => $month,
            'days' => $monitor->monthCard($model, $month),
            'excursions' => SimTemperatureExcursion::query()->where('sim_temperature_point_id', $model->id)
                ->whereBetween('started_at', [$month->startOfMonth(), $month->endOfMonth()])->orderBy('started_at')->get(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Laporan penyimpangan suhu `PSU-`: bacaan, bets terdampak, tindak lanjut, verifikasi. */
    public function excursion(Request $request, SimWorkspace $workspace, int $excursion, TemperatureMonitor $monitor): View
    {
        $this->enter($request, $workspace);

        $model = SimTemperatureExcursion::query()->with(['point.location', 'handler:id,name', 'verifier:id,name'])->findOrFail($excursion);
        $from = CarbonImmutable::instance($model->started_at)->subHours(6);
        $to = ($model->ended_at ? CarbonImmutable::instance($model->ended_at)->addHours(6) : CarbonImmutable::now())->min(CarbonImmutable::now());

        return view('simulation.print.temperature-excursion', [
            'excursion' => $model,
            'from' => $from,
            'to' => $to,
            'chartPoints' => TemperatureMonitor::chartPoints($monitor->readings($model->point, $from, $to)),
            'outside' => $monitor->readings($model->point, $model->started_at, $model->ended_at ?? CarbonImmutable::now())
                ->filter(fn ($reading) => $model->point->isOutOfRange((float) $reading->temperature))->values(),
            'batches' => TemperatureMonitor::affectedBatches($model),
            'handlerRole' => SimRole::tryFrom((string) $model->handler_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Label kode batang aset (isi = nomor aset). Saringan sama dengan register: ?lokasi=, ?kelompok=, ?status=, ?aset=id. */
    public function assetLabels(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);

        $assets = $request->integer('aset') > 0
            ? SimAsset::query()->with('location')->whereKey($request->integer('aset'))->get()
            : AssetIndex::registerQuery((string) $request->query('lokasi', ''), (string) $request->query('kelompok', ''), (string) $request->query('status', ''), '')->get();

        return view('simulation.print.labels', [
            'title' => 'Label Aset',
            'description' => 'Kode batang Code 128 berisi nomor aset. Tempel pada badan aset; pindai di menu Pindai Kode Batang.',
            'labels' => $assets->map(fn (SimAsset $asset) => [
                'code' => $asset->barcode(),
                'tag' => $asset->location->code ?? '–',
                'title' => $asset->name,
                'lines' => array_values(array_filter([$asset->asset_group->label(), $asset->serial_number ? 'SN '.$asset->serial_number : null, 'Perolehan '.$asset->acquired_on->translatedFormat('M Y')])),
            ])->all(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Berita acara serah terima aset (mutasi `MTA-`). */
    public function assetMovement(Request $request, SimWorkspace $workspace, int $movement): View
    {
        $this->enter($request, $workspace);

        $model = SimAssetMovement::query()->with(['asset.item', 'fromLocation', 'toLocation', 'mover:id,name'])->findOrFail($movement);

        return view('simulation.print.asset-movement', [
            'movement' => $model,
            'moverRole' => SimRole::tryFrom((string) $model->mover_sim_role)?->label(),
            'bookValue' => DepreciationSchedule::bookValue($model->asset, $model->moved_at),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Berita acara penghapusan aset (`PHA-` yang disetujui). */
    public function assetDisposal(Request $request, SimWorkspace $workspace, int $disposal): View
    {
        $this->enter($request, $workspace);

        $model = SimAssetDisposal::query()->with(['asset.location', 'asset.item', 'requester:id,name', 'decider:id,name'])->findOrFail($disposal);
        abort_unless($model->status === AssetDisposalStatus::Approved, 404, 'Berita acara tersedia setelah penghapusan disetujui.');

        return view('simulation.print.asset-disposal', [
            'disposal' => $model,
            'requesterRole' => SimRole::tryFrom((string) $model->requester_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Daftar penyusutan satu bulan (pratinjau atau penetapan `PSY-`). Saringan: ?bulan=Y-m (bawaan bulan lalu). */
    public function depreciation(Request $request, SimWorkspace $workspace, AssetReports $reports): View
    {
        $this->enter($request, $workspace);

        return view('simulation.print.depreciation', [
            'report' => $reports->depreciation(AssetIndex::parseMonth((string) $request->query('bulan', ''))),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function depreciationExport(Request $request, SimWorkspace $workspace, string $format, AssetReports $reports): Response
    {
        $this->enter($request, $workspace);

        $report = $reports->depreciation(AssetIndex::parseMonth((string) $request->query('bulan', '')));
        $lines = AssetReports::exportLines($report);
        $name = 'daftar-penyusutan-'.$report['month']->format('Y-m').'-'.now()->format('Ymd-His');

        return $format === 'csv'
            ? ReportExporter::csvResponse($lines, "{$name}.csv")
            : ReportExporter::xlsxResponse($lines, "{$name}.xlsx", 'Daftar penyusutan', AssetReports::HEADER_INDEX);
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
