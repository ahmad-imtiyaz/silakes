<?php

use App\Actions\Simulation\Logistics\DecideStockRequest;
use App\Actions\Simulation\Logistics\HoldStock;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\ReceiveStockTransfer;
use App\Actions\Simulation\Logistics\RequestStock;
use App\Actions\Simulation\Logistics\ShipStock;
use App\Enums\SimRole;
use App\Enums\StockHoldReason;
use App\Enums\StockLocationType;
use App\Enums\StockMovementType;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Logistics\InventoryReport;
use App\Simulation\Logistics\StockLedger;
use Carbon\CarbonImmutable;

/*
 * U-05C laporan persediaan bulanan & dasbor (langkah 15-4): saldo awal + masuk − keluar = saldo akhir,
 * sama dengan kartu stok (uji rancangan 11). Tanggal uji 15 Feb 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function reportLoc(string $code): SimStockLocation
{
    return SimStockLocation::query()->where('code', $code)->firstOrFail();
}

function reportItem(string $code): SimItem
{
    return SimItem::query()->where('code', $code)->firstOrFail();
}

/** Bukti praktik lewat action: terima 100 kasa ke GF, kirim 30 ke IGD, IGD menerima. */
function reportPracticeFlow(SimWorkspace $ws): void
{
    asSimRole($ws, SimRole::PharmacyWarehouse, function () {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0001')->firstOrFail();
        $line = $order->lines->firstWhere('sim_item_id', reportItem('BHP-001')->id);
        app(ReceiveGoods::class)->handle($order, [['line_id' => $line->id, 'delivered' => 100, 'accepted' => 100, 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31']]);
    });

    $transfer = asSimRole($ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(reportLoc('IGD'), reportLoc('GF'), [reportItem('BHP-001')->id => 30]));
    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer));
    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer));
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer));
}

test('laporan bulanan: saldo awal + masuk − keluar = saldo akhir, sama dengan kartu stok dan saldo bets', function () {
    $ws = $this->ws;
    reportPracticeFlow($ws);

    inWorkspace($ws, function () {
        $report = app(InventoryReport::class);
        $ledger = app(StockLedger::class);
        $february = $report->monthly(CarbonImmutable::parse('2027-02-01'));

        // Default: semua gudang (GF dan GU), setiap barang yang punya riwayat.
        expect(collect($february)->pluck('location.code')->unique()->values()->all())->toBe(['GF', 'GU']);

        foreach ($february as $row) {
            expect($row['opening'] + $row['in'] - $row['out'])->toBe($row['closing'])
                ->and($row['closing'])->toBe($ledger->balance($row['item'], $row['location']));
        }

        $kasa = collect($february)->first(fn ($row) => $row['item']->code === 'BHP-001' && $row['location']->code === 'GF');
        expect([$kasa['in'], $kasa['closing']])->toBe([100, 90])
            ->and($kasa['out'])->toBe($kasa['opening'] + 100 - 90)
            ->and($kasa['in_value'])->toBe(750000.0);

        // Saldo akhir Januari = saldo awal Februari.
        $january = collect($report->monthly(CarbonImmutable::parse('2027-01-01')))->keyBy(fn ($row) => $row['item']->code.'@'.$row['location']->code);
        foreach ($february as $row) {
            expect($january->get($row['item']->code.'@'.$row['location']->code)['closing'] ?? 0)->toBe($row['opening']);
        }

        // Laporan untuk lokasi unit juga bisa dihitung.
        $igd = collect($report->monthly(CarbonImmutable::parse('2027-02-01'), [reportLoc('IGD')->id]))->first(fn ($row) => $row['item']->code === 'BHP-001');
        expect($igd['closing'])->toBe(35);
    });
});

test('dasbor: masuk, keluar, saldo per gudang, distribusi per unit, peringatan, dan stok tertahan', function () {
    $ws = $this->ws;
    reportPracticeFlow($ws);
    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(HoldStock::class)->handle(
        SimStockBatch::query()->where('batch_number', 'SPT-2512X')->firstOrFail(), 30, StockHoldReason::Expired, 'Kedaluwarsa 10 hari lalu'));

    inWorkspace($ws, function () {
        $dashboard = app(InventoryReport::class)->dashboard(CarbonImmutable::parse('2027-02-01'));

        expect($dashboard['received'])->toBe(['quantity' => 100, 'value' => 750000.0])
            ->and($dashboard['flows'][StockMovementType::TransferOut->value]['quantity'])->toBe(30)
            ->and($dashboard['flows'][StockMovementType::HoldIn->value]['quantity'])->toBe(30)
            ->and($dashboard['held'])->toBe(1);

        $igd = collect($dashboard['distribution'])->first(fn ($row) => $row['location']->code === 'IGD');
        expect($igd['received'])->toBe(30)
            ->and($igd['received_value'])->toBe(225000.0)
            ->and($igd['used'])->toBeGreaterThan(0);

        $balances = collect($dashboard['balances'])->keyBy(fn ($row) => $row['location']->code);
        $ledger = app(StockLedger::class);
        $gfTotal = SimItem::query()->get()->sum(fn (SimItem $item) => $ledger->balance($item, reportLoc('GF')));

        expect($balances->keys()->all())->toBe(SimStockLocation::query()->whereIn('type', [StockLocationType::Warehouse->value, StockLocationType::Quarantine->value])->orderBy('id')->pluck('code')->all())
            ->and($balances['GF']['quantity'])->toBe($gfTotal)
            ->and($balances['KRT']['quantity'])->toBe(30)
            ->and($dashboard['warnings']['below_min'])->toBe(1)
            ->and($dashboard['warnings']['expired'])->toBe(0);
    });
});
