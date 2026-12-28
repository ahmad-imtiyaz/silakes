<?php

use App\Actions\Simulation\Logistics\CancelStockRequest;
use App\Actions\Simulation\Logistics\DecideStockRequest;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\ReceiveStockTransfer;
use App\Actions\Simulation\Logistics\RecordStockUsage;
use App\Actions\Simulation\Logistics\RequestStock;
use App\Actions\Simulation\Logistics\SaveItem;
use App\Actions\Simulation\Logistics\SaveSupplier;
use App\Actions\Simulation\Logistics\ShipStock;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransfer;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Logistics\BatchData;
use App\Simulation\Logistics\StockLedger;
use App\Simulation\SimGate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05C inti (langkah 15-2): penerimaan dari pesanan, permintaan → persetujuan → kirim → terima,
 * pemakaian, FEFO/FIFO, konversi kemasan, dan kewenangan per gudang.
 * Rancangan: docs/erd/11-u05c-logistik.md.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function logiItem(string $code): SimItem
{
    return SimItem::query()->where('code', $code)->firstOrFail();
}

function logiLocation(string $code): SimStockLocation
{
    return SimStockLocation::query()->where('code', $code)->firstOrFail();
}

function logiBalance(SimWorkspace $workspace, string $item, string $location): int
{
    return inWorkspace($workspace, fn () => app(StockLedger::class)->balance(logiItem($item), logiLocation($location)));
}

/**
 * Terima barang dari pesanan sebagai Petugas Gudang Farmasi/Umum.
 *
 * @param  list<array<string, mixed>>  $entries  'item' => kode barang (diubah ke line_id)
 */
function logiReceive(SimWorkspace $workspace, string $po, array $entries, SimRole $role = SimRole::PharmacyWarehouse): mixed
{
    return asSimRole($workspace, $role, function () use ($po, $entries) {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', $po)->firstOrFail();
        $rows = array_map(function (array $entry) use ($order) {
            $line = $order->lines->firstWhere('sim_item_id', logiItem($entry['item'])->id);

            return ['line_id' => $line->id, ...array_diff_key($entry, ['item' => true])];
        }, $entries);

        return app(ReceiveGoods::class)->handle($order, $rows, 'SJ-FIKTIF-01');
    });
}

/**
 * Permintaan unit → disetujui → dikirim (status dalam perjalanan).
 *
 * @param  array<string, int>  $quantities  kode barang => jumlah
 */
function logiShip(SimWorkspace $workspace, string $from, string $to, array $quantities, SimRole $warehouse = SimRole::PharmacyWarehouse): SimStockTransfer
{
    $transfer = asSimRole($workspace, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(
        logiLocation($to),
        logiLocation($from),
        collect($quantities)->mapWithKeys(fn (int $qty, string $code) => [logiItem($code)->id => $qty])->all(),
    ));
    asSimRole($workspace, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer));

    return asSimRole($workspace, $warehouse, fn () => app(ShipStock::class)->handle($transfer));
}

test('bukti praktik: gudang 20 + terima 100 − kirim 30 = 90, IGD 5 + 30 = 35 (uji penerimaan U-05)', function () {
    $ws = $this->ws;

    expect(logiBalance($ws, 'BHP-001', 'GF'))->toBe(20)
        ->and(logiBalance($ws, 'BHP-001', 'IGD'))->toBe(5);

    logiReceive($ws, 'PO-0001', [['item' => 'BHP-001', 'delivered' => 100, 'accepted' => 100, 'batch_number' => 'ksa-2712c', 'expires_on' => '2027-12-31']]);
    expect(logiBalance($ws, 'BHP-001', 'GF'))->toBe(120);

    $transfer = logiShip($ws, 'GF', 'IGD', ['BHP-001' => 30]);

    // Selama dalam perjalanan: gudang sudah berkurang, IGD belum bertambah.
    expect($transfer->status)->toBe(StockTransferStatus::InTransit)
        ->and(logiBalance($ws, 'BHP-001', 'GF'))->toBe(90)
        ->and(logiBalance($ws, 'BHP-001', 'IGD'))->toBe(5)
        ->and(inWorkspace($ws, fn () => app(StockLedger::class)->inTransit(logiItem('BHP-001'), logiLocation('IGD'))))->toBe(30);

    asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer, 'Diterima lengkap'));

    expect(logiBalance($ws, 'BHP-001', 'GF'))->toBe(90)
        ->and(logiBalance($ws, 'BHP-001', 'IGD'))->toBe(35)
        ->and(inWorkspace($ws, fn () => app(StockLedger::class)->inTransit(logiItem('BHP-001'))))->toBe(0)
        ->and($transfer->refresh()->status)->toBe(StockTransferStatus::Received);

    // Kartu stok kedua lokasi berakhir di angka yang sama dengan saldo bets.
    inWorkspace($ws, function () {
        foreach (['GF' => 90, 'IGD' => 35] as $code => $expected) {
            $last = SimStockMovement::query()->where('sim_item_id', logiItem('BHP-001')->id)
                ->where('sim_stock_location_id', logiLocation($code)->id)->orderByDesc('id')->first();
            $sum = (int) SimStockMovement::query()->where('sim_item_id', logiItem('BHP-001')->id)
                ->where('sim_stock_location_id', logiLocation($code)->id)->sum('quantity');

            expect($last->balance_after)->toBe($expected)->and($sum)->toBe($expected);
        }
    });

    expect(Activity::query()->whereIn('event', ['goods_received', 'stock_requested', 'stock_request_approved', 'stock_shipped', 'stock_transfer_received'])->count())->toBe(5);
});

test('pengiriman memilih bets kedaluwarsa terdekat dulu (FEFO) dan bets ikut pindah ke unit', function () {
    $ws = $this->ws;
    logiReceive($ws, 'PO-0001', [['item' => 'BHP-001', 'delivered' => 100, 'accepted' => 100, 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31']]);
    $transfer = logiShip($ws, 'GF', 'IGD', ['BHP-001' => 30]);

    inWorkspace($ws, function () use ($transfer) {
        $shipped = SimStockMovement::query()->where('reference_id', $transfer->id)->where('type', StockMovementType::TransferOut->value)
            ->orderBy('id')->get()->map(fn (SimStockMovement $m) => [$m->batch->batch_number, $m->quantity])->all();

        expect($shipped)->toBe([['KSA-2611A', -8], ['KSA-2702B', -12], ['KSA-2712C', -10]]);
    });

    asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer));

    inWorkspace($ws, function () {
        $igd = SimStockBatch::query()->where('sim_stock_location_id', logiLocation('IGD')->id)->where('sim_item_id', logiItem('BHP-001')->id)
            ->pluck('quantity', 'batch_number')->all();
        $source = SimStockBatch::query()->where('sim_stock_location_id', logiLocation('GF')->id)->where('batch_number', 'KSA-2611A')->first();
        $copy = SimStockBatch::query()->where('sim_stock_location_id', logiLocation('IGD')->id)->where('batch_number', 'KSA-2611A')->first();

        expect($igd)->toEqual(['KSA-2611A' => 13, 'KSA-2702B' => 12, 'KSA-2712C' => 10])
            ->and($copy->expires_on->toDateString())->toBe($source->expires_on->toDateString())
            ->and($copy->unit_cost)->toBe($source->unit_cost);
    });
});

test('bets kedaluwarsa dan stok di karantina dilewati; stok layak kurang ditolak', function () {
    $ws = $this->ws;

    inWorkspace($ws, function () {
        $ledger = app(StockLedger::class);
        $spuit = logiItem('BHP-002');

        // 30 pcs bets SPT-2512X sudah kedaluwarsa: saldo 150, yang layak hanya 120.
        expect($ledger->balance($spuit, logiLocation('GF')))->toBe(150)
            ->and($ledger->available($spuit, logiLocation('GF')))->toBe(120);

        DB::transaction(fn () => $ledger->stockIn($spuit, logiLocation('KRT'), new BatchData('SPT-UJI', now()->addYear(), 1800, now()), 10, StockMovementType::HoldIn));

        expect($ledger->balance($spuit, logiLocation('KRT')))->toBe(10)
            ->and($ledger->available($spuit, logiLocation('KRT')))->toBe(0);
    });

    expect(fn () => logiShip($ws, 'GF', 'IGD', ['BHP-002' => 130]))
        ->toThrow(BusinessRuleException::class, 'Stok layak Spuit 3 ml di Gudang Farmasi hanya 120 pcs');

    $transfer = logiShip($ws, 'GF', 'IGD', ['BHP-002' => 100]);

    inWorkspace($ws, function () use ($transfer) {
        $batches = SimStockMovement::query()->where('reference_id', $transfer->id)->where('type', StockMovementType::TransferOut->value)
            ->get()->map(fn (SimStockMovement $m) => $m->batch->batch_number)->unique()->values()->all();

        expect($batches)->toBe(['SPT-2706'])
            ->and(SimStockBatch::query()->where('batch_number', 'SPT-2512X')->value('quantity'))->toBe(30);
    });
});

test('barang tanpa kedaluwarsa keluar menurut urutan masuk (FIFO), juga saat dipakai di unit', function () {
    $ws = $this->ws;
    $transfer = logiShip($ws, 'GU', 'URM', ['UMM-001' => 6], SimRole::GeneralWarehouse);
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer));

    inWorkspace($ws, function () {
        expect(SimStockBatch::query()->where('sim_stock_location_id', logiLocation('GU')->id)->where('sim_item_id', logiItem('UMM-001')->id)->pluck('quantity', 'batch_number')->all())
            ->toEqual(['AWAL-1' => 0, 'AWAL-2' => 6])
            ->and(SimStockBatch::query()->where('sim_stock_location_id', logiLocation('URM')->id)->where('sim_item_id', logiItem('UMM-001')->id)->pluck('quantity', 'batch_number')->all())
            ->toEqual(['AWAL-1' => 6, 'AWAL-2' => 2]);
    });

    $usage = asSimRole($ws, SimRole::RequestingUnit, fn () => app(RecordStockUsage::class)->handle(logiLocation('URM'), logiItem('UMM-001'), 7, 'Cetak formulir'));

    inWorkspace($ws, function () use ($usage) {
        $picked = SimStockMovement::query()->where('reference_id', $usage->id)->where('type', StockMovementType::Usage->value)
            ->orderBy('id')->get()->map(fn (SimStockMovement $m) => [$m->batch->batch_number, $m->quantity])->all();

        expect($picked)->toBe([['AWAL-1', -6], ['AWAL-2', -1]])
            ->and($usage->usage_number)->toBe('PKI-0012'); // 11 pemakaian riwayat paket data
    });

    expect(logiBalance($ws, 'UMM-001', 'URM'))->toBe(1)
        ->and(logiBalance($ws, 'UMM-001', 'GU'))->toBe(6);
});

test('penerimaan menambah stok sebesar jumlah lolos dan mencatat sisa pesanan', function () {
    $ws = $this->ws;
    $receipt = logiReceive($ws, 'PO-0001', [
        ['item' => 'BHP-001', 'delivered' => 100, 'accepted' => 95, 'condition_note' => '5 bungkus kemasan sobek', 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31'],
    ]);

    expect($receipt->receipt_number)->toBe('PNR-0001')
        ->and(logiBalance($ws, 'BHP-001', 'GF'))->toBe(115);

    inWorkspace($ws, function () use ($receipt) {
        $order = SimPurchaseOrder::query()->with('lines.item')->where('po_number', 'PO-0001')->first();
        $kasa = $order->lines->firstWhere('sim_item_id', logiItem('BHP-001')->id);
        $line = $receipt->lines()->first();

        expect($order->status)->toBe(PurchaseOrderStatus::Partial)
            ->and($kasa->received_quantity)->toBe(95)
            ->and($kasa->remaining())->toBe(5)
            ->and($line->rejected_quantity)->toBe(5)
            ->and((float) $line->unit_cost)->toBe(7500.0);
    });

    // Sisa kasa 5 + spuit 100 dalam dua bets: pesanan selesai.
    logiReceive($ws, 'PO-0001', [
        ['item' => 'BHP-001', 'delivered' => 5, 'accepted' => 5, 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31'],
        ['item' => 'BHP-002', 'delivered' => 60, 'accepted' => 60, 'batch_number' => 'SPT-2801', 'expires_on' => '2028-01-31'],
        ['item' => 'BHP-002', 'delivered' => 40, 'accepted' => 40, 'batch_number' => 'SPT-2802', 'expires_on' => '2028-02-29'],
    ]);

    expect(inWorkspace($ws, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0001')->first()->status))->toBe(PurchaseOrderStatus::Completed)
        ->and(logiBalance($ws, 'BHP-001', 'GF'))->toBe(120)
        ->and(logiBalance($ws, 'BHP-002', 'GF'))->toBe(250)
        ->and(fn () => logiReceive($ws, 'PO-0001', [['item' => 'BHP-001', 'delivered' => 1, 'accepted' => 1, 'batch_number' => 'X', 'expires_on' => '2027-12-31']]))
        ->toThrow(BusinessRuleException::class, 'berstatus Selesai');
});

test('penerimaan menolak isian yang tidak sesuai aturan', function () {
    $ws = $this->ws;
    $kasa = fn (array $override) => [['item' => 'BHP-001', 'delivered' => 10, 'accepted' => 10, 'batch_number' => 'KSA-1', 'expires_on' => '2027-12-31', ...$override]];

    expect(fn () => logiReceive($ws, 'PO-0001', $kasa(['accepted' => 8])))->toThrow(BusinessRuleException::class, 'tulis kondisi atau alasan')
        ->and(fn () => logiReceive($ws, 'PO-0001', $kasa(['accepted' => 11])))->toThrow(BusinessRuleException::class, 'tidak boleh melebihi jumlah yang datang')
        ->and(fn () => logiReceive($ws, 'PO-0001', $kasa(['batch_number' => ''])))->toThrow(BusinessRuleException::class, 'nomor bets wajib diisi')
        ->and(fn () => logiReceive($ws, 'PO-0001', $kasa(['expires_on' => null])))->toThrow(BusinessRuleException::class, 'tanggal kedaluwarsa wajib diisi')
        ->and(fn () => logiReceive($ws, 'PO-0001', $kasa(['expires_on' => '2027-02-15'])))->toThrow(BusinessRuleException::class, 'sudah kedaluwarsa')
        ->and(fn () => logiReceive($ws, 'PO-0001', $kasa(['delivered' => 120, 'accepted' => 101, 'condition_note' => 'lebih'])))->toThrow(BusinessRuleException::class, 'melebihi sisa pesanan')
        ->and(fn () => logiReceive($ws, 'PO-0001', $kasa(['delivered' => 0, 'accepted' => 0])))->toThrow(BusinessRuleException::class, 'minimal untuk satu baris');

    // Kelebihan kiriman boleh dicatat sebagai ditolak; barang tanpa kedaluwarsa memakai nomor penerimaan sebagai bets.
    logiReceive($ws, 'PO-0001', $kasa(['delivered' => 105, 'accepted' => 100, 'condition_note' => 'Kelebihan kiriman dikembalikan']));
    $receipt = logiReceive($ws, 'PO-0002', [['item' => 'UMM-001', 'delivered' => 10, 'accepted' => 10]], SimRole::GeneralWarehouse);

    expect(logiBalance($ws, 'BHP-001', 'GF'))->toBe(120)
        ->and(inWorkspace($ws, fn () => SimStockBatch::query()->where('sim_item_id', logiItem('UMM-001')->id)->where('batch_number', $receipt->receipt_number)->value('quantity')))->toBe(10);
});

test('konversi kemasan: 10 box kasa = 100 bungkus', function () {
    inWorkspace($this->ws, function () {
        $kasa = logiItem('BHP-001');

        expect($kasa->toBaseQuantity(10, true))->toBe(100)
            ->and($kasa->toBaseQuantity(7, false))->toBe(7)
            ->and($kasa->conversionLabel())->toBe('1 box = 10 bungkus')
            ->and($kasa->quantityLabel(100))->toBe('100 bungkus (10 box)')
            ->and($kasa->quantityLabel(35))->toBe('35 bungkus')
            ->and(logiItem('UMM-003')->conversionLabel())->toBeNull();
    });
});

test('alur permintaan: setujui sebagian dengan alasan, kirim, batal, dan status yang dijaga', function () {
    $ws = $this->ws;
    $request = fn (array $qty, string $from = 'GF') => asSimRole($ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(
        logiLocation('IGD'), logiLocation($from), collect($qty)->mapWithKeys(fn ($q, $code) => [logiItem($code)->id => $q])->all(),
    ));

    expect(fn () => $request(['UMM-001' => 2]))->toThrow(BusinessRuleException::class, 'disimpan di Gudang Umum')
        ->and(fn () => $request([]))->toThrow(BusinessRuleException::class, 'minimal untuk satu barang')
        ->and(fn () => asSimRole($ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(logiLocation('GF'), logiLocation('GU'), [logiItem('UMM-001')->id => 1])))
        ->toThrow(BusinessRuleException::class, 'Pilih lokasi unit');

    $transfer = $request(['BHP-001' => 10, 'BHP-004' => 20]);
    expect($transfer->transfer_number)->toBe('PMT-0004'); // 3 permintaan riwayat paket data

    expect(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer)))
        ->toThrow(BusinessRuleException::class, 'belum disetujui');

    $lines = $transfer->lines()->get()->keyBy(fn ($line) => $line->item->code);
    $approve = fn (?string $note) => asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer, [$lines['BHP-004']->id => 10], $note));

    expect(fn () => $approve(null))->toThrow(BusinessRuleException::class, 'Tulis alasan');
    $approve('Stok masker dibagi rata antarunit');

    $transfer = logiShipExisting($ws, $transfer);
    expect($transfer->lines()->get()->pluck('shipped_quantity')->sort()->values()->all())->toBe([10, 10])
        ->and(fn () => asSimRole($ws, SimRole::RequestingUnit, fn () => app(CancelStockRequest::class)->handle($transfer, 'Tidak jadi')))
        ->toThrow(BusinessRuleException::class, 'tidak bisa dibatalkan');

    asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer));
    expect(fn () => asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer)))
        ->toThrow(BusinessRuleException::class, 'hanya kiriman yang sedang dalam perjalanan');

    // Permintaan lain ditolak dan dibatalkan dengan alasan.
    $rejected = $request(['BHP-005' => 10]);
    expect(fn () => asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->reject($rejected, ' ')))->toThrow(BusinessRuleException::class, 'alasan penolakan');
    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->reject($rejected, 'Stok unit masih cukup'));

    $cancelled = $request(['BHP-005' => 5]);
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(CancelStockRequest::class)->handle($cancelled, 'Salah pilih barang'));

    expect($rejected->refresh()->status)->toBe(StockTransferStatus::Rejected)
        ->and($cancelled->refresh()->status)->toBe(StockTransferStatus::Cancelled)
        ->and($cancelled->cancel_reason)->toBe('Salah pilih barang');
});

function logiShipExisting(SimWorkspace $workspace, SimStockTransfer $transfer): SimStockTransfer
{
    return asSimRole($workspace, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer));
}

test('gudang boleh mengirim lebih kecil dari yang disetujui dengan alasan', function () {
    $ws = $this->ws;
    $transfer = asSimRole($ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(logiLocation('IGD'), logiLocation('GF'), [logiItem('FRM-002')->id => 20]));
    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer));
    $line = $transfer->lines()->first();

    // Gudang hanya punya 15 botol infus.
    expect(fn () => logiShipExisting($ws, $transfer))->toThrow(BusinessRuleException::class, 'hanya 15 botol')
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer, [$line->id => 15])))
        ->toThrow(BusinessRuleException::class, 'Tulis alasan');

    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer, [$line->id => 15], 'Stok gudang tinggal 15'));

    expect(logiBalance($ws, 'FRM-002', 'GF'))->toBe(0)
        ->and($transfer->refresh()->ship_note)->toBe('Stok gudang tinggal 15');
});

test('pemakaian di unit mengurangi saldo unit dan ditolak di gudang atau bila stok kurang', function () {
    $ws = $this->ws;
    $usage = asSimRole($ws, SimRole::RequestingUnit, fn () => app(RecordStockUsage::class)->handle(logiLocation('IGD'), logiItem('BHP-001'), 4, 'Perawatan luka (simulasi)'));

    expect(logiBalance($ws, 'BHP-001', 'IGD'))->toBe(1)
        ->and($usage->quantity)->toBe(4)
        ->and(fn () => asSimRole($ws, SimRole::RequestingUnit, fn () => app(RecordStockUsage::class)->handle(logiLocation('IGD'), logiItem('BHP-001'), 2)))
        ->toThrow(BusinessRuleException::class, 'hanya 1 bungkus')
        ->and(fn () => asSimRole($ws, SimRole::RequestingUnit, fn () => app(RecordStockUsage::class)->handle(logiLocation('GF'), logiItem('BHP-001'), 1)))
        ->toThrow(BusinessRuleException::class, 'bukan di gudang');

    expect(Activity::query()->where('event', 'stock_used')->first()->properties['sim_role'])->toBe('requesting_unit');
});

test('kewenangan dipisah per gudang dan per peran', function () {
    $ws = $this->ws;

    // Petugas Gudang Umum tidak bisa menerima barang Gudang Farmasi, dan sebaliknya.
    expect(fn () => logiReceive($ws, 'PO-0001', [['item' => 'BHP-001', 'delivered' => 1, 'accepted' => 1, 'batch_number' => 'A', 'expires_on' => '2027-12-31']], SimRole::GeneralWarehouse))
        ->toThrow(AuthorizationException::class, 'Peran Petugas Gudang Umum tidak berhak mengelola barang dan stok Gudang Farmasi')
        ->and(fn () => logiReceive($ws, 'PO-0002', [['item' => 'UMM-001', 'delivered' => 1, 'accepted' => 1]], SimRole::PharmacyWarehouse))
        ->toThrow(AuthorizationException::class);

    $transfer = asSimRole($ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(logiLocation('URM'), logiLocation('GU'), [logiItem('UMM-002')->id => 10]));

    expect(fn () => asSimRole($ws, SimRole::RequestingUnit, fn () => app(DecideStockRequest::class)->approve($transfer)))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($ws, SimRole::GeneralWarehouse, fn () => app(DecideStockRequest::class)->approve($transfer)))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($ws, SimRole::FrontDesk, fn () => app(RequestStock::class)->handle(logiLocation('IGD'), logiLocation('GF'), [logiItem('BHP-001')->id => 1])))->toThrow(AuthorizationException::class);

    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer));
    expect(fn () => logiShipExisting($ws, $transfer))->toThrow(AuthorizationException::class);

    // Pemisahan tugas: yang mencatat tidak menyetujui; Pimpinan tidak membuka stok (hanya dasbor, langkah 15-4).
    expect(SimRole::PharmacyWarehouse->can(SimAbility::ApproveLogistics))->toBeFalse()
        ->and(SimRole::Approver->can(SimAbility::ManagePharmacyStock))->toBeFalse()
        ->and(SimRole::RequestingUnit->can(SimAbility::ApproveLogistics))->toBeFalse()
        ->and(SimRole::Procurement->can(SimAbility::ManageGeneralStock))->toBeFalse()
        ->and(SimRole::FinanceOfficer->can(SimAbility::ViewStock))->toBeTrue()
        ->and(SimRole::Executive->can(SimAbility::ViewStock))->toBeFalse()
        ->and(SimRole::FrontDesk->can(SimAbility::ViewStock))->toBeFalse();

    // Dosen pengampu hanya membaca.
    app(CurrentWorkspace::class)->run($ws, function () {
        $gate = app(SimGate::class);

        expect($gate->allows(SimAbility::ViewStock))->toBeTrue()
            ->and($gate->allows(SimAbility::ManagePharmacyStock))->toBeFalse()
            ->and($gate->allows(SimAbility::ApproveLogistics))->toBeFalse();
    }, supervisor: true);
});

test('data barang diubah gudangnya; data pemasok oleh Petugas Pengadaan', function () {
    $ws = $this->ws;
    $data = fn (array $override = []) => inWorkspace($ws, fn () => [
        'code' => 'bhp-006', 'name' => 'Plester luka', 'category' => 'bmhp', 'base_unit' => 'lembar', 'package_unit' => 'box',
        'package_size' => 100, 'has_expiry' => true, 'warehouse_id' => logiLocation('GF')->id, 'rack' => 'B-6', 'min_stock' => 50, ...$override,
    ]);

    $item = asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data()));
    expect($item->code)->toBe('BHP-006')->and($item->conversionLabel())->toBe('1 box = 100 lembar');

    expect(fn () => asSimRole($ws, SimRole::GeneralWarehouse, fn () => app(SaveItem::class)->handle($data(['code' => 'BHP-007']))))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data(['code' => 'BHP-001']))))->toThrow(BusinessRuleException::class, 'sudah dipakai')
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data(['code' => 'BHP-007', 'warehouse_id' => inWorkspace($ws, fn () => logiLocation('GU')->id)]))))->toThrow(BusinessRuleException::class, 'disimpan di Gudang Farmasi')
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data(['code' => 'BHP-007', 'package_size' => 1]))))->toThrow(BusinessRuleException::class, 'minimal 2');

    // Barang yang sudah punya kartu stok tidak boleh diganti satuan dasarnya.
    $kasa = inWorkspace($ws, fn () => logiItem('BHP-001'));
    expect(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data(['code' => 'BHP-001', 'name' => 'Kasa steril 16×16 cm', 'base_unit' => 'box', 'package_unit' => null]), $kasa)))
        ->toThrow(BusinessRuleException::class, 'satuan dasar tidak bisa diubah');

    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data(['code' => 'BHP-001', 'name' => 'Kasa steril 16×16 cm', 'base_unit' => 'bungkus', 'package_size' => 10, 'rack' => 'B-9', 'min_stock' => 25]), $kasa));
    expect($kasa->refresh()->rack)->toBe('B-9')->and($kasa->min_stock)->toBe(25);

    $supplier = asSimRole($ws, SimRole::Procurement, fn () => app(SaveSupplier::class)->handle(['code' => 'sup-04', 'name' => 'UD Contoh Fiktif', 'contact' => ' ']));
    expect($supplier->code)->toBe('SUP-04')->and($supplier->contact)->toBeNull()
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveSupplier::class)->handle(['code' => 'SUP-05', 'name' => 'X'])))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(SaveSupplier::class)->handle(['code' => 'SUP-01', 'name' => 'X'])))->toThrow(BusinessRuleException::class, 'sudah dipakai');
});
