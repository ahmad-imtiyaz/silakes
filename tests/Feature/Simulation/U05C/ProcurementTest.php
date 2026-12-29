<?php

use App\Actions\Simulation\Logistics\ClosePurchaseOrder;
use App\Actions\Simulation\Logistics\CreatePurchaseOrder;
use App\Actions\Simulation\Logistics\DecideProcurementPlan;
use App\Actions\Simulation\Logistics\PrepareProcurementPlan;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\ReviseProcurementPlan;
use App\Actions\Simulation\Logistics\SaveDemandProposal;
use App\Enums\ProcurementPlanStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimDemandProposal;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Logistics\ProcurementPlanner;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05C perencanaan & pengadaan (langkah 15-4): usulan unit → rencana kebutuhan (rumus keputusan 2)
 * → persetujuan → pesanan per pemasok → tutup pesanan. Rancangan: docs/erd/11-u05c-logistik.md.
 * Tanggal uji 15 Feb 2027, jadi konsumsi bulan lalu = Januari 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function procItem(string $code): SimItem
{
    return SimItem::query()->where('code', $code)->firstOrFail();
}

function procLocation(string $code): SimStockLocation
{
    return SimStockLocation::query()->where('code', $code)->firstOrFail();
}

function procPropose(SimWorkspace $ws, string $unit, string $item, string $month, int $quantity): ?SimDemandProposal
{
    return asSimRole($ws, SimRole::RequestingUnit, fn () => app(SaveDemandProposal::class)->handle(procLocation($unit), procItem($item), CarbonImmutable::parse($month), $quantity, 'Perkiraan kunjungan naik (simulasi)'));
}

function procPrepare(SimWorkspace $ws, string $month): SimProcurementPlan
{
    return asSimRole($ws, SimRole::Procurement, fn () => app(PrepareProcurementPlan::class)->handle(CarbonImmutable::parse($month)));
}

function procLine(SimProcurementPlan $plan, string $item): mixed
{
    return $plan->lines()->whereHas('item', fn ($q) => $q->where('code', $item))->firstOrFail();
}

test('rumus kebutuhan: konsumsi 25, usulan 30, minimum 20, saldo 25 → 25; hasil negatif menjadi 0', function () {
    expect(ProcurementPlanner::need(stockOnHand: 25, consumption: 25, unitProposal: 30, minStock: 20))->toBe(25)
        ->and(ProcurementPlanner::need(stockOnHand: 25, consumption: 30, unitProposal: 10, minStock: 20))->toBe(25)
        ->and(ProcurementPlanner::need(stockOnHand: 500, consumption: 5, unitProposal: 0, minStock: 10))->toBe(0);
});

test('usulan unit: satu per unit per barang per bulan, bisa diubah dan dihapus, tidak untuk bulan lewat', function () {
    $ws = $this->ws;

    procPropose($ws, 'IGD', 'FRM-002', '2027-03-01', 30);
    procPropose($ws, 'IGD', 'FRM-002', '2027-03-20', 35);
    procPropose($ws, 'POLI-UMUM', 'FRM-002', '2027-03-01', 5);

    inWorkspace($ws, function () {
        expect(SimDemandProposal::query()->count())->toBe(2)
            ->and(app(ProcurementPlanner::class)->unitProposal(procItem('FRM-002'), CarbonImmutable::parse('2027-03-01')))->toBe(40);
    });

    procPropose($ws, 'POLI-UMUM', 'FRM-002', '2027-03-01', 0);
    expect(inWorkspace($ws, fn () => SimDemandProposal::query()->count()))->toBe(1);

    expect(fn () => procPropose($ws, 'IGD', 'FRM-002', '2027-01-01', 10))->toThrow(BusinessRuleException::class, 'bulan yang sudah lewat')
        ->and(fn () => procPropose($ws, 'GF', 'FRM-002', '2027-03-01', 10))->toThrow(BusinessRuleException::class, 'unit pemakai')
        ->and(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(SaveDemandProposal::class)->handle(procLocation('IGD'), procItem('FRM-002'), CarbonImmutable::parse('2027-03-01'), 10)))
        ->toThrow(AuthorizationException::class);
});

test('rencana kebutuhan memakai saldo layak, konsumsi Januari, dan usulan unit; cairan infus masuk rencana', function () {
    $ws = $this->ws;
    procPropose($ws, 'IGD', 'FRM-002', '2027-03-01', 35);

    $plan = procPrepare($ws, '2027-03-01');

    expect($plan->status)->toBe(ProcurementPlanStatus::Draft)
        ->and($plan->plan_number)->toBe('RKB-0001')
        ->and($plan->consumption_month->toDateString())->toBe('2027-01-01');

    inWorkspace($ws, function () use ($plan) {
        expect($plan->lines()->count())->toBe(SimItem::query()->stockable()->where('is_active', true)->count());

        // Cairan infus: saldo layak GF 15 + IGD 6 = 21, konsumsi Januari 4, usulan 35, minimum 40 → 35 + 40 − 21 = 54.
        $infus = procLine($plan, 'FRM-002');
        expect([$infus->stock_on_hand, $infus->consumption, $infus->unit_proposal, $infus->min_stock, $infus->calculated_quantity, $infus->proposed_quantity])
            ->toBe([21, 4, 35, 40, 54, 54]);

        // Spuit: bets kedaluwarsa SPT-2512X (30) tidak dihitung sebagai saldo layak.
        $spuit = procLine($plan, 'BHP-002');
        expect($spuit->stock_on_hand)->toBe(140)
            ->and($spuit->consumption)->toBe(6);

        // Kasa: saldo cukup → kebutuhan 0.
        expect(procLine($plan, 'BHP-001')->calculated_quantity)->toBe(max(0, 5 + 15 - 25));
    });

    expect(fn () => procPrepare($ws, '2027-03-15'))->toThrow(BusinessRuleException::class, 'sudah punya rencana kebutuhan RKB-0001')
        ->and(fn () => procPrepare($ws, '2027-01-01'))->toThrow(BusinessRuleException::class, 'bulan berjalan')
        ->and(fn () => asSimRole($ws, SimRole::Approver, fn () => app(PrepareProcurementPlan::class)->handle(CarbonImmutable::parse('2027-04-01'))))
        ->toThrow(AuthorizationException::class);
});

test('jumlah usulan yang berbeda dari rumus wajib beralasan; hitung ulang mengambil usulan unit terbaru', function () {
    $ws = $this->ws;
    $plan = procPrepare($ws, '2027-03-01');
    $infus = inWorkspace($ws, fn () => procLine($plan, 'FRM-002'));

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->update($plan, [$infus->id => ['proposed_quantity' => 30]])))
        ->toThrow(BusinessRuleException::class, 'tulis alasan');

    asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->update($plan, [
        $infus->id => ['proposed_quantity' => 30, 'adjust_reason' => 'Dibulatkan ke kelipatan dus isi 20 + sisa ruang rak', 'unit_price' => 12500],
    ]));

    expect($infus->refresh()->proposed_quantity)->toBe(30)
        ->and((float) $infus->unit_price)->toBe(12500.0)
        ->and($infus->adjust_reason)->not->toBeNull();

    // Usulan unit baru lalu hitung ulang: hasil rumus berubah, jumlah usulan yang sudah beralasan tetap.
    procPropose($ws, 'IGD', 'FRM-002', '2027-03-01', 50);
    asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->recalculate($plan));

    $infus->refresh();
    expect($infus->unit_proposal)->toBe(50)
        ->and($infus->calculated_quantity)->toBe(50 + 40 - 21)
        ->and($infus->proposed_quantity)->toBe(30);
});

test('rencana diajukan → usulan unit bulan itu terkunci → disetujui Pemberi Persetujuan → pesanan per pemasok', function () {
    $ws = $this->ws;
    procPropose($ws, 'IGD', 'FRM-002', '2027-03-01', 35);
    $plan = procPrepare($ws, '2027-03-01');

    asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->submit($plan));
    expect($plan->refresh()->status)->toBe(ProcurementPlanStatus::Submitted);

    expect(fn () => procPropose($ws, 'IGD', 'FRM-002', '2027-03-01', 99))->toThrow(BusinessRuleException::class, 'sudah diajukan')
        ->and(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(DecideProcurementPlan::class)->approve($plan)))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->update($plan, [])))->toThrow(BusinessRuleException::class, 'tidak bisa diubah');

    // Sebelum disetujui, pesanan belum bisa dibuat.
    $supplier = inWorkspace($ws, fn () => SimSupplier::query()->where('code', 'SUP-01')->firstOrFail());
    $infusId = inWorkspace($ws, fn () => procItem('FRM-002')->id);
    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(CreatePurchaseOrder::class)->handle($plan, $supplier, [$infusId => ['quantity' => 54, 'unit_price' => 12500]])))
        ->toThrow(BusinessRuleException::class, 'sudah disetujui');

    asSimRole($ws, SimRole::Approver, fn () => app(DecideProcurementPlan::class)->approve($plan, 'Sesuai anggaran simulasi'));
    expect($plan->refresh()->status)->toBe(ProcurementPlanStatus::Approved);

    // Usulan pesanan dikelompokkan per pemasok utama + gudang.
    $groups = inWorkspace($ws, fn () => app(ProcurementPlanner::class)->orderSuggestions($plan));
    $infusGroup = collect($groups)->first(fn ($group) => collect($group['lines'])->contains(fn ($line) => $line['item']->code === 'FRM-002'));
    expect($infusGroup['supplier']->code)->toBe('SUP-01')
        ->and($infusGroup['warehouse']->code)->toBe('GF');

    $order = asSimRole($ws, SimRole::Procurement, fn () => app(CreatePurchaseOrder::class)->handle($plan, $supplier, [$infusId => ['quantity' => 40, 'unit_price' => 12500]], 'Pesanan bulanan (simulasi)'));

    expect($order->po_number)->toBe('PO-0004')
        ->and($order->status)->toBe(PurchaseOrderStatus::Ordered)
        ->and($order->sim_procurement_plan_id)->toBe($plan->id)
        ->and($order->location->code)->toBe('GF')
        ->and($order->total())->toBe(500000.0);

    // Sisa rencana tinggal 14; tidak boleh dipesan melebihi sisa.
    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(CreatePurchaseOrder::class)->handle($plan, $supplier, [$infusId => ['quantity' => 15, 'unit_price' => 12500]])))
        ->toThrow(BusinessRuleException::class, 'sisa rencana');

    expect(Activity::query()->whereIn('event', ['procurement_plan_prepared', 'procurement_plan_submitted', 'procurement_plan_approved', 'purchase_order_created'])->count())->toBe(4);
});

test('rencana ditolak wajib beralasan, lalu bulan itu boleh disusun ulang', function () {
    $ws = $this->ws;
    $plan = procPrepare($ws, '2027-04-01');
    $infus = inWorkspace($ws, fn () => procLine($plan, 'FRM-002'));
    asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->submit($plan));

    expect(fn () => asSimRole($ws, SimRole::Approver, fn () => app(DecideProcurementPlan::class)->reject($plan, '')))->toThrow(BusinessRuleException::class, 'alasan');

    asSimRole($ws, SimRole::Approver, fn () => app(DecideProcurementPlan::class)->reject($plan, 'Anggaran bulan April belum tersedia'));
    expect($plan->refresh()->status)->toBe(ProcurementPlanStatus::Rejected)
        ->and($plan->decision_note)->toBe('Anggaran bulan April belum tersedia');

    $again = procPrepare($ws, '2027-04-01');
    expect($again->plan_number)->toBe('RKB-0002')
        ->and($infus->exists)->toBeTrue();
});

test('pesanan yang sisanya tidak dikirim bisa ditutup dengan alasan; pesanan selesai tidak perlu ditutup', function () {
    $ws = $this->ws;
    $order = inWorkspace($ws, fn () => SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0001')->firstOrFail());
    $kasaLine = inWorkspace($ws, fn () => $order->lines->firstWhere('sim_item_id', procItem('BHP-001')->id));

    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ReceiveGoods::class)->handle($order, [
        ['line_id' => $kasaLine->id, 'delivered' => 60, 'accepted' => 60, 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31'],
    ]));
    expect($order->refresh()->status)->toBe(PurchaseOrderStatus::Partial);

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(ClosePurchaseOrder::class)->handle($order, 'ok')))->toThrow(BusinessRuleException::class, 'alasan')
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ClosePurchaseOrder::class)->handle($order, 'Pemasok kehabisan stok')))->toThrow(AuthorizationException::class);

    asSimRole($ws, SimRole::Procurement, fn () => app(ClosePurchaseOrder::class)->handle($order, 'Pemasok kehabisan stok spuit (simulasi)'));

    expect($order->refresh()->status)->toBe(PurchaseOrderStatus::Closed)
        ->and($order->close_reason)->toBe('Pemasok kehabisan stok spuit (simulasi)')
        ->and(Activity::query()->where('event', 'purchase_order_closed')->value('properties')['remaining'] ?? null)->toBe(40 + 100);

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(ClosePurchaseOrder::class)->handle($order, 'Ditutup dua kali')))->toThrow(BusinessRuleException::class, 'tidak perlu ditutup');
});

test('izin dasbor persediaan: Pimpinan dan peran logistik boleh, Pimpinan tetap tidak melihat stok', function () {
    expect(SimRole::Executive->can(SimAbility::ViewInventoryDashboard))->toBeTrue()
        ->and(SimRole::Executive->can(SimAbility::ViewStock))->toBeFalse()
        ->and(SimRole::Procurement->can(SimAbility::ViewInventoryDashboard))->toBeTrue()
        ->and(SimRole::FinanceOfficer->can(SimAbility::ViewInventoryDashboard))->toBeTrue()
        ->and(SimRole::FrontDesk->can(SimAbility::ViewInventoryDashboard))->toBeFalse();
});
