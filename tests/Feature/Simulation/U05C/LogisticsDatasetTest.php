<?php

use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Logistics\HoldStock;
use App\Actions\Simulation\Logistics\PrepareProcurementPlan;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\StartStockOpname;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimRole;
use App\Enums\StockHoldReason;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransfer;
use App\Models\Simulation\SimStockUsage;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuLogisticsData;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Logistics\StockLedger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
 * Paket data logistik U-05C: kondisi awal bukti praktik, kartu stok yang konsisten,
 * isolasi kelompok, arsip, dan reset.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
});

function datasetBalance(SimWorkspace $workspace, string $item, string $location): int
{
    return inWorkspace($workspace, fn () => app(StockLedger::class)->balance(
        SimItem::query()->where('code', $item)->firstOrFail(),
        SimStockLocation::query()->where('code', $location)->firstOrFail(),
    ));
}

function datasetReceiveKasa(SimWorkspace $workspace): void
{
    asSimRole($workspace, SimRole::PharmacyWarehouse, function () {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0001')->firstOrFail();
        $line = $order->lines->firstWhere('sim_item_id', SimItem::query()->where('code', 'BHP-001')->value('id'));

        app(ReceiveGoods::class)->handle($order, [['line_id' => $line->id, 'delivered' => 100, 'accepted' => 100, 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31']]);
    });
}

test('paket data menyiapkan kondisi awal bukti praktik dan data induk logistik', function () {
    $ws = seededWorkspace();

    inWorkspace($ws, function () {
        expect(SimStockLocation::query()->orderBy('id')->pluck('code')->all())->toBe(['GF', 'GU', 'IGD', 'POLI-UMUM', 'MLT', 'URM', 'KRT'])
            ->and(SimSupplier::query()->count())->toBe(3)
            ->and(SimItem::query()->count())->toBe(15)
            ->and(SimItem::query()->stockable()->count())->toBe(13)
            ->and(SimItem::query()->where('code', 'BHP-001')->first()->warehouse->code)->toBe('GF')
            ->and(SimStockLocation::query()->where('code', 'IGD')->first()->serviceUnit->code)->toBe('IGD')
            ->and(SimPurchaseOrder::query()->operational()->orderBy('po_number')->pluck('status', 'po_number')->map->value->all())
            ->toBe(['PO-0001' => 'ordered', 'PO-0002' => 'ordered', 'PO-0003' => 'ordered'])
            // Dokumen riwayat sebelum saldo awal (Tahap 3, bahan evaluasi pemasok): selesai/ditutup, tanpa kartu stok.
            ->and(SimPurchaseOrder::query()->where('is_history', true)->orderBy('po_number')->pluck('status', 'po_number')->map->value->all())
            ->toBe(['PO-H001' => 'completed', 'PO-H002' => 'completed', 'PO-H003' => 'closed', 'PO-H004' => 'completed', 'PO-H005' => 'closed',
                'PO-H006' => 'completed', 'PO-H007' => 'completed', 'PO-H008' => 'completed', 'PO-H009' => 'completed', 'PO-H010' => 'completed']);

        $kasaGf = SimStockBatch::query()->whereHas('location', fn ($q) => $q->where('code', 'GF'))
            ->whereHas('item', fn ($q) => $q->where('code', 'BHP-001'))->orderBy('expires_on')->get();

        expect($kasaGf->pluck('quantity', 'batch_number')->all())->toBe(['KSA-2611A' => 8, 'KSA-2702B' => 12])
            ->and($kasaGf->first()->daysToExpiry())->toBe(45);

        // Jebakan: bets spuit kedaluwarsa, bets sarung tangan yang ditarik ada di gudang dan IGD.
        $expired = SimStockBatch::query()->where('batch_number', 'SPT-2512X')->first();
        expect($expired->isExpired())->toBeTrue()
            ->and(SimStockBatch::query()->where('batch_number', 'SRT-2603R')->get()->map(fn ($b) => $b->location->code)->sort()->values()->all())->toBe(['GF', 'IGD']);

        // Cairan infus di bawah stok minimum gudang.
        $infus = SimItem::query()->where('code', 'FRM-002')->first();
        expect(app(StockLedger::class)->balance($infus, $infus->warehouse))->toBeLessThan($infus->min_stock);
    });

    expect(datasetBalance($ws, 'BHP-001', 'GF'))->toBe(20)
        ->and(datasetBalance($ws, 'BHP-001', 'IGD'))->toBe(5);
});

test('kartu stok paket data konsisten dengan saldo bets dan punya riwayat sebulan', function () {
    $ws = seededWorkspace();

    inWorkspace($ws, function () {
        foreach (SimStockBatch::query()->get() as $batch) {
            expect((int) $batch->movements()->sum('quantity'))->toBe($batch->quantity, "Bets {$batch->batch_number}");
        }

        // Saldo setelah baris terakhir kartu stok = saldo barang di lokasi itu.
        $last = SimStockMovement::query()->selectRaw('max(id) as id')->groupBy('sim_item_id', 'sim_stock_location_id')->pluck('id');
        foreach (SimStockMovement::query()->whereIn('id', $last)->get() as $movement) {
            expect($movement->balance_after)->toBe(app(StockLedger::class)->balance($movement->item, $movement->location));
        }

        $kasaIgd = SimStockMovement::query()->whereHas('item', fn ($q) => $q->where('code', 'BHP-001'))
            ->whereHas('location', fn ($q) => $q->where('code', 'IGD'))->orderBy('moved_at')->orderBy('id')->get();

        expect($kasaIgd->map(fn ($m) => [$m->type->value, $m->quantity, $m->balance_after])->all())->toBe([
            ['transfer_in', 10, 10],
            ['usage', -3, 7],
            ['usage', -2, 5],
        ]);

        expect(SimStockTransfer::query()->where('status', StockTransferStatus::Received->value)->count())->toBe(3)
            ->and(SimStockUsage::query()->count())->toBe(11)
            ->and(SimStockMovement::query()->where('type', StockMovementType::Opening->value)->whereNotNull('user_id')->exists())->toBeFalse()
            ->and(SimStockMovement::query()->where('type', StockMovementType::Usage->value)->where('moved_at', '>=', now()->subDays(30))->exists())->toBeTrue();
    });
});

test('riwayat paket data selalu sesudah tanggal masuk bets dan jebakan selaras dengan bets', function () {
    $payload = RsuLogisticsData::payload();
    $received = collect($payload['stock_batches'])->pluck('received_days_ago')->filter();
    $batches = collect($payload['stock_batches'])->map(fn ($b) => $b['item'].':'.$b['batch']);

    expect(collect($payload['stock_history'])->max('days_ago'))->toBeLessThan($received->min());

    foreach (RsuLogisticsData::traps() as $trap) {
        if (isset($trap['batch_number'])) {
            expect($batches)->toContain($trap['item_code'].':'.$trap['batch_number']);
        }
    }

    foreach (RsuLogisticsData::expectedResults()['held_batches'] as $held) {
        expect($batches)->toContain($held);
    }

    $notice = $payload['recall_notices'][0];
    expect($notice['item'].':'.$notice['batch'])->toBe('BHP-003:SRT-2603R')
        ->and(collect(RsuSehatBersamaDataset::traps())->pluck('key'))->toContain('expired_batch', 'recalled_batch')
        ->and(RsuSehatBersamaDataset::expectedResults()['U-05C']['balances_after_practice'])->toBe(['GF' => 90, 'IGD' => 35])
        ->and(RsuSehatBersamaDataset::monthPayload()['items'])->toBe($payload['items']);
});

test('gudang tiap kelompok terpisah, ikut diarsipkan, dan reset memulihkan saldo awal', function () {
    Storage::fake(ArchiveAndResetWorkspace::DISK);
    $session = createPracticumSession(studentCount: 2, groupSize: 1);
    $lecturer = $session->practicumClass->lecturer;
    [$workspace, $other] = app(PrepareSession::class)->handle($session, $lecturer)->all();
    app(StartSession::class)->handle($session->refresh(), $lecturer);
    $this->actingAs(User::factory()->mahasiswa()->create());

    datasetReceiveKasa($workspace);

    // Data langkah 15-4 ikut diarsipkan dan dihapus saat reset.
    asSimRole($workspace, SimRole::Procurement, fn () => app(PrepareProcurementPlan::class)->handle(CarbonImmutable::parse('2027-03-01')));
    asSimRole($workspace, SimRole::GeneralWarehouse, fn () => app(StartStockOpname::class)->handle(SimStockLocation::query()->where('code', 'GU')->firstOrFail()));
    asSimRole($workspace, SimRole::PharmacyWarehouse, fn () => app(HoldStock::class)->handle(
        SimStockBatch::query()->where('batch_number', 'SPT-2512X')->firstOrFail(), 30, StockHoldReason::Expired, 'Kedaluwarsa 10 hari lalu'));

    expect(datasetBalance($workspace, 'BHP-001', 'GF'))->toBe(120)
        ->and(datasetBalance($other, 'BHP-001', 'GF'))->toBe(20)
        ->and(datasetBalance($workspace, 'BHP-002', 'KRT'))->toBe(30)
        ->and(datasetBalance($other, 'BHP-002', 'KRT'))->toBe(0);

    $archive = app(ArchiveAndResetWorkspace::class)->handle($workspace, $lecturer, 'Mengulang latihan logistik');
    $snapshot = json_decode(Storage::disk('local')->get($archive->snapshot_path), true);

    expect(collect($snapshot['tables']['sim_goods_receipts'])->reject(fn ($row) => str_starts_with($row['receipt_number'], 'PNR-H')))->toHaveCount(1)
        ->and(collect($snapshot['tables']['sim_stock_movements'])->where('type', 'receipt'))->toHaveCount(1)
        ->and(datasetBalance($workspace, 'BHP-001', 'GF'))->toBe(20)
        ->and(inWorkspace($workspace, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0001')->first()->status))->toBe(PurchaseOrderStatus::Ordered)
        ->and(DB::table('sim_stock_movements')->where('sim_workspace_id', $workspace->id)->where('type', 'receipt')->count())->toBe(0);

    foreach (['sim_procurement_plans', 'sim_stock_opnames', 'sim_stock_holds'] as $table) {
        expect(collect($snapshot['tables'][$table]))->toHaveCount(1)
            ->and(DB::table($table)->where('sim_workspace_id', $workspace->id)->count())->toBe(0);
    }

    expect(datasetBalance($workspace, 'BHP-002', 'GF'))->toBe(150)
        ->and(datasetBalance($workspace, 'BHP-002', 'KRT'))->toBe(0);
});
