<?php

use App\Actions\Simulation\Finance\RecordSupplierInvoice;
use App\Actions\Simulation\Logistics\CreatePurchaseOrder;
use App\Actions\Simulation\Logistics\DecideProcurementPlan;
use App\Actions\Simulation\Logistics\DecideSupplierEvaluation;
use App\Actions\Simulation\Logistics\PrepareProcurementPlan;
use App\Actions\Simulation\Logistics\PrepareReorderPlan;
use App\Actions\Simulation\Logistics\PrepareSupplierEvaluation;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\ReviseProcurementPlan;
use App\Actions\Simulation\Logistics\ReviseSupplierEvaluation;
use App\Actions\Simulation\Logistics\SaveItem;
use App\Actions\Simulation\Logistics\SaveSupplier;
use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimRole;
use App\Enums\SupplierEvaluationStatus;
use App\Enums\SupplierRating;
use App\Enums\SupplierRecommendation;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuLogisticsData;
use App\Simulation\Finance\BudgetReport;
use App\Simulation\Finance\IncomingSupplierInvoices;
use App\Simulation\Logistics\ReorderPlanner;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/*
 * U-05C pengembangan (langkah 22-2): titik pesan ulang + usulan pemesanan ulang `RPU-` dan evaluasi pemasok
 * E-1–E-4 dari transaksi. Rancangan: docs/erd/18-u05c-pengembangan.md (angka kunci buatan sendiri).
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function rsItem(string $code): SimItem
{
    return SimItem::query()->where('code', $code)->firstOrFail();
}

function rsSupplier(string $code): SimSupplier
{
    return SimSupplier::query()->where('code', $code)->firstOrFail();
}

function rsEvaluate(SimWorkspace $ws, string $supplier, int $days = 90): SimSupplierEvaluation
{
    return asSimRole($ws, SimRole::Procurement, fn () => app(PrepareSupplierEvaluation::class)
        ->handle(rsSupplier($supplier), CarbonImmutable::today()->subDays($days), CarbonImmutable::today()));
}

/** @return array<string, float|null> */
function rsPercents(SimSupplierEvaluation $evaluation): array
{
    return collect($evaluation->criteria)->mapWithKeys(fn ($c) => [$c['key'] => $c['percent']])->all();
}

function rsRecordAnfInvoice(SimWorkspace $ws): void
{
    $incoming = inWorkspace($ws, fn () => collect(app(IncomingSupplierInvoices::class)->all($ws))->firstWhere('number', 'ANF/INV/0417'));

    asSimRole($ws, SimRole::FinanceOfficer, fn () => app(RecordSupplierInvoice::class)->handle($incoming->order, [
        'supplier_invoice_number' => $incoming->number,
        'invoice_date' => $incoming->date->toDateString(),
        'due_date' => $incoming->dueDate->toDateString(),
        'lines' => $incoming->formLines(),
    ]));
}

test('rumus titik pesan ulang: 40 + ⌈6 × 5 ÷ 30⌉ = 41; usulan = stok maksimum − tersedia, tidak negatif', function () {
    expect(ReorderPlanner::reorderPoint(minStock: 40, usage: 6, leadTimeDays: 5))->toBe(41)
        ->and(ReorderPlanner::reorderPoint(minStock: 20, usage: 0, leadTimeDays: 7))->toBe(20)
        ->and(ReorderPlanner::reorderPoint(minStock: 10, usage: 31, leadTimeDays: 30))->toBe(41)
        ->and(ReorderPlanner::suggestedQuantity(maxStock: 100, available: 21))->toBe(79)
        ->and(ReorderPlanner::suggestedQuantity(maxStock: 100, available: 130))->toBe(0);
});

test('paket RSU: cairan infus mencapai titik pesan ulang 41 dengan stok layak 21 → usulan 79 (kunci jawaban)', function () {
    $expected = RsuLogisticsData::expectedResults()['reorder'];

    inWorkspace($this->ws, function () use ($expected) {
        $figures = app(ReorderPlanner::class)->figures(rsItem($expected['item']));

        expect($figures->usage)->toBe($expected['usage_30_days'])
            ->and($figures->leadTimeDays)->toBe($expected['lead_time_days'])
            ->and($figures->reorderPoint)->toBe($expected['reorder_point'])
            ->and($figures->stockOnHand)->toBe($expected['stock_on_hand'])
            ->and($figures->inProcess)->toBe(0)
            ->and($figures->reached)->toBeTrue()
            ->and($figures->suggestedQuantity)->toBe($expected['quantity'])
            ->and(app(ReorderPlanner::class)->candidates()->map(fn ($f) => $f->item->code)->all())->toContain('FRM-002');

        // Barang tanpa stok maksimum tidak dihitung titik pesan ulangnya.
        $item = rsItem('FRM-001');
        $item->max_stock = null;
        expect(app(ReorderPlanner::class)->figures($item))->toBeNull();
    });
});

test('usulan pemesanan ulang RPU- → setujui → pesanan; jumlah dalam proses mencegah pesan dua kali', function () {
    $ws = $this->ws;

    $plan = asSimRole($ws, SimRole::Procurement, fn () => app(PrepareReorderPlan::class)->handle('Stok infus menipis (simulasi)'));
    $line = $plan->lines()->whereHas('item', fn ($q) => $q->where('code', 'FRM-002'))->firstOrFail();

    expect($plan->kind)->toBe(ProcurementPlanKind::Reorder)
        ->and($plan->plan_number)->toStartWith('RPU-')
        ->and($line->reorder_point)->toBe(41)
        ->and($line->lead_time_days)->toBe(5)
        ->and($line->max_stock)->toBe(100)
        ->and($line->calculated_quantity)->toBe(79)
        ->and($line->proposed_quantity)->toBe(79);

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(PrepareReorderPlan::class)->handle()))
        ->toThrow(BusinessRuleException::class, 'Masih ada usulan pemesanan ulang');

    // Hitung ulang tetap memakai rumus titik pesan ulang.
    $plan = asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->recalculate($plan));
    expect($plan->lines()->whereKey($line->id)->value('calculated_quantity'))->toBe(79);

    asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->submit($plan));

    // Setelah diajukan, jumlahnya terhitung "dalam proses", jadi infus tidak diusulkan lagi.
    inWorkspace($ws, function () {
        $figures = app(ReorderPlanner::class)->figures(rsItem('FRM-002'));
        expect($figures->inProcess)->toBe(79)
            ->and($figures->suggestedQuantity)->toBe(0)
            ->and($figures->reached)->toBeFalse();
    });

    $plan = asSimRole($ws, SimRole::Approver, fn () => app(DecideProcurementPlan::class)->approve($plan));
    expect($plan->status)->toBe(ProcurementPlanStatus::Approved);

    $order = asSimRole($ws, SimRole::Procurement, fn () => app(CreatePurchaseOrder::class)
        ->handle($plan, rsSupplier('SUP-01'), [rsItem('FRM-002')->id => ['quantity' => 79, 'unit_price' => 12500]]));

    expect($order->expected_at->toDateString())->toBe('2027-02-20')
        ->and($order->is_history)->toBeFalse();

    inWorkspace($ws, fn () => expect(app(ReorderPlanner::class)->figures(rsItem('FRM-002'))->inProcess)->toBe(79));
});

test('tanggal janji datang pesanan bisa diisi, tetapi tidak boleh sebelum hari ini', function () {
    $ws = $this->ws;
    $plan = asSimRole($ws, SimRole::Procurement, fn () => app(PrepareReorderPlan::class)->handle());
    asSimRole($ws, SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->submit($plan));
    $plan = asSimRole($ws, SimRole::Approver, fn () => app(DecideProcurementPlan::class)->approve($plan));
    $lines = [rsItem('FRM-002')->id => ['quantity' => 10, 'unit_price' => 12500]];

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(CreatePurchaseOrder::class)->handle($plan, rsSupplier('SUP-01'), $lines, null, CarbonImmutable::yesterday())))
        ->toThrow(BusinessRuleException::class, 'janji datang');

    $order = asSimRole($ws, SimRole::Procurement, fn () => app(CreatePurchaseOrder::class)->handle($plan, rsSupplier('SUP-01'), $lines, null, CarbonImmutable::parse('2027-02-25')));
    expect($order->expected_at->toDateString())->toBe('2027-02-25');
});

test('rencana kebutuhan bulanan tidak terganggu oleh usulan pemesanan ulang', function () {
    $ws = $this->ws;
    asSimRole($ws, SimRole::Procurement, fn () => app(PrepareReorderPlan::class)->handle());

    $monthly = asSimRole($ws, SimRole::Procurement, fn () => app(PrepareProcurementPlan::class)->handle(CarbonImmutable::parse('2027-02-01')));

    expect($monthly->kind)->toBe(ProcurementPlanKind::Monthly)
        ->and($monthly->plan_number)->toStartWith('RKB-');
});

test('paket RSU: dokumen riwayat PO-H… terbaca, tetapi tidak masuk anggaran dan tidak bisa ditagih', function () {
    $ws = $this->ws;

    inWorkspace($ws, function () {
        expect(SimPurchaseOrder::query()->count())->toBe(13)
            ->and(SimPurchaseOrder::query()->operational()->pluck('po_number')->all())->toBe(['PO-0001', 'PO-0002', 'PO-0003'])
            ->and(SimPurchaseOrder::query()->where('po_number', 'PO-H003')->first()->status)->toBe(PurchaseOrderStatus::Closed)
            ->and(SimPurchaseOrder::query()->where('po_number', 'PO-0001')->value('expected_at'))->not->toBeNull()
            ->and(app(BudgetReport::class)->years())->toBe([2027]);
    });

    expect(fn () => asSimRole($ws, SimRole::FinanceOfficer, fn () => app(RecordSupplierInvoice::class)->handle(
        SimPurchaseOrder::query()->where('po_number', 'PO-H001')->firstOrFail(),
        ['supplier_invoice_number' => 'X-1', 'invoice_date' => '2027-02-10', 'due_date' => '2027-03-10', 'lines' => []],
    )))->toThrow(BusinessRuleException::class, 'riwayat');
});

test('evaluasi CV Alkes 90 hari: waktu 80%, jumlah 95%, mutu 98% → 90,76 Baik; tagihan harga berbeda → 84,65 Cukup', function () {
    $ws = $this->ws;
    $expected = RsuLogisticsData::expectedResults()['supplier_evaluation'];

    $evaluation = rsEvaluate($ws, $expected['supplier']);
    $percents = rsPercents($evaluation);

    expect($evaluation->evaluation_number)->toStartWith('EVP-')
        ->and($percents['E-1'])->toEqual($expected['criteria']['E-1'])
        ->and($percents['E-2'])->toEqual($expected['criteria']['E-2'])
        ->and($percents['E-3'])->toEqual($expected['criteria']['E-3'])
        ->and($percents['E-4'])->toBeNull()
        ->and((float) $evaluation->score)->toBe($expected['score'])
        ->and($evaluation->rating)->toBe(SupplierRating::from($expected['rating']))
        ->and($evaluation->recommendation)->toBe(SupplierRecommendation::Continue);

    $e1 = collect($evaluation->criteria)->firstWhere('key', 'E-1');
    expect(collect($e1['sources'])->where('ok', false)->pluck('number')->all())->toBe(['PNR-H001']);

    rsRecordAnfInvoice($ws);
    $evaluation = asSimRole($ws, SimRole::Procurement, fn () => app(ReviseSupplierEvaluation::class)->recalculate($evaluation));

    expect(rsPercents($evaluation)['E-4'])->toEqual($expected['price_percent'])
        ->and((float) $evaluation->score)->toBe($expected['score_with_invoice'])
        ->and($evaluation->rating)->toBe(SupplierRating::from($expected['rating_with_invoice']))
        ->and($evaluation->recommendation)->toBe(SupplierRecommendation::Coach);
});

test('evaluasi pemasok lain dan kriteria tanpa data tidak dihitung', function () {
    $ws = $this->ws;

    $medika = rsEvaluate($ws, 'SUP-01');
    $toko = rsEvaluate($ws, 'SUP-03');

    expect((float) $medika->score)->toBe(100.0)
        ->and($medika->rating)->toBe(SupplierRating::Good)
        ->and(rsPercents($toko))->toEqual(['E-1' => 50, 'E-2' => 100, 'E-3' => 100, 'E-4' => null])
        ->and((float) $toko->score)->toBe(82.35)
        ->and($toko->rating)->toBe(SupplierRating::Fair);

    // Periode tanpa transaksi: tidak ada nilai, jadi tidak bisa diajukan.
    $empty = asSimRole($ws, SimRole::Procurement, fn () => app(PrepareSupplierEvaluation::class)
        ->handle(rsSupplier('SUP-02'), CarbonImmutable::parse('2026-09-01'), CarbonImmutable::parse('2026-10-31')));

    expect($empty->score)->toBeNull()
        ->and($empty->rating)->toBeNull()
        ->and(collect($empty->criteria)->where('included', true))->toBeEmpty();

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(ReviseSupplierEvaluation::class)->submit($empty)))
        ->toThrow(BusinessRuleException::class, 'Belum ada transaksi');

    expect(fn () => rsEvaluate($ws, 'SUP-02'))->toThrow(BusinessRuleException::class, 'belum diputuskan');
});

test('periode evaluasi harus sah', function () {
    $ws = $this->ws;
    $make = fn (string $start, string $end) => asSimRole($ws, SimRole::Procurement, fn () => app(PrepareSupplierEvaluation::class)
        ->handle(rsSupplier('SUP-01'), CarbonImmutable::parse($start), CarbonImmutable::parse($end)));

    expect(fn () => $make('2027-02-10', '2027-02-01'))->toThrow(BusinessRuleException::class, 'Tanggal awal')
        ->and(fn () => $make('2027-02-01', '2027-02-16'))->toThrow(BusinessRuleException::class, 'hari ini')
        ->and(fn () => $make('2025-12-01', '2027-02-15'))->toThrow(BusinessRuleException::class, 'satu tahun');
});

test('rekomendasi berbeda dari saran wajib beralasan; angka dibekukan saat diajukan; diputuskan Pemberi Persetujuan', function () {
    $ws = $this->ws;
    $evaluation = rsEvaluate($ws, 'SUP-02');
    $revise = fn (Closure $do) => asSimRole($ws, SimRole::Procurement, fn () => $do(app(ReviseSupplierEvaluation::class)));

    expect(fn () => $revise(fn ($a) => $a->update($evaluation, 'replace', null, null)))
        ->toThrow(BusinessRuleException::class, 'Tulis alasan');

    $evaluation = $revise(fn ($a) => $a->update($evaluation, 'coach', 'Ada barang ditolak karena kemasan sobek (simulasi).', 'Catatan evaluasi'));
    expect($evaluation->recommendation)->toBe(SupplierRecommendation::Coach)
        ->and($evaluation->notes)->toBe('Catatan evaluasi');

    // Rekomendasi pilihan petugas tidak ditimpa saat dihitung ulang.
    $evaluation = $revise(fn ($a) => $a->recalculate($evaluation));
    expect($evaluation->recommendation)->toBe(SupplierRecommendation::Coach)
        ->and($evaluation->recommendation_reason)->not->toBeNull();

    $evaluation = $revise(fn ($a) => $a->submit($evaluation));
    $frozen = $evaluation->criteria;
    expect($evaluation->status)->toBe(SupplierEvaluationStatus::Submitted);

    // Transaksi baru sesudah diajukan tidak mengubah lembar evaluasi.
    rsRecordAnfInvoice($ws);
    expect(SimSupplierEvaluation::query()->find($evaluation->id)->criteria)->toBe($frozen);
    expect(fn () => $revise(fn ($a) => $a->recalculate($evaluation)))->toThrow(BusinessRuleException::class, 'tidak bisa diubah');

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(DecideSupplierEvaluation::class)->approve($evaluation)))
        ->toThrow(AuthorizationException::class);
    expect(fn () => asSimRole($ws, SimRole::Approver, fn () => app(DecideSupplierEvaluation::class)->reject($evaluation, 'no')))
        ->toThrow(BusinessRuleException::class, 'alasan penolakan');

    $evaluation = asSimRole($ws, SimRole::Approver, fn () => app(DecideSupplierEvaluation::class)->approve($evaluation, 'Setuju pembinaan.'));
    expect($evaluation->status)->toBe(SupplierEvaluationStatus::Approved)
        ->and($evaluation->decision_note)->toBe('Setuju pembinaan.');

    // Setelah diputuskan, evaluasi baru boleh disusun.
    expect(rsEvaluate($ws, 'SUP-02')->status)->toBe(SupplierEvaluationStatus::Draft);
});

test('hak akses: hanya Petugas Pengadaan yang menyusun evaluasi dan usulan pemesanan ulang', function () {
    $ws = $this->ws;

    foreach ([SimRole::PharmacyWarehouse, SimRole::Approver, SimRole::FinanceOfficer] as $role) {
        expect(fn () => asSimRole($ws, $role, fn () => app(PrepareSupplierEvaluation::class)
            ->handle(rsSupplier('SUP-01'), CarbonImmutable::today()->subDays(90), CarbonImmutable::today())))
            ->toThrow(AuthorizationException::class);
        expect(fn () => asSimRole($ws, $role, fn () => app(PrepareReorderPlan::class)->handle()))
            ->toThrow(AuthorizationException::class);
    }
});

test('penerimaan terlambat dari pesanan baru ikut menurunkan ketepatan waktu', function () {
    $ws = $this->ws;
    $this->travel(6)->days(); // PO-0001 dijanjikan 7 hari setelah dipesan (3 hari lalu) → kini 2 hari terlambat

    asSimRole($ws, SimRole::PharmacyWarehouse, function () {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0001')->firstOrFail();
        $line = $order->lines->firstWhere('sim_item_id', rsItem('BHP-001')->id);
        app(ReceiveGoods::class)->handle($order, [['line_id' => $line->id, 'delivered' => 100, 'accepted' => 100, 'batch_number' => 'KSA-2712C', 'expires_on' => '2028-12-31']]);
    });

    $e1 = collect(rsEvaluate($ws, 'SUP-02')->criteria)->firstWhere('key', 'E-1');
    expect($e1['numerator'])->toBe(4)
        ->and($e1['denominator'])->toBe(6)
        ->and(collect($e1['sources'])->last()['note'])->toBe('Terlambat 2 hari');
});

test('isian waktu tunggu pemasok dan stok maksimum divalidasi', function () {
    $ws = $this->ws;

    expect(fn () => asSimRole($ws, SimRole::Procurement, fn () => app(SaveSupplier::class)->handle(['code' => 'SUP-01', 'name' => 'PT Medika Sejahtera Fiktif', 'lead_time_days' => 200], rsSupplier('SUP-01'))))
        ->toThrow(BusinessRuleException::class, 'Waktu tunggu');

    $supplier = asSimRole($ws, SimRole::Procurement, fn () => app(SaveSupplier::class)->handle(['code' => 'SUP-01', 'name' => 'PT Medika Sejahtera Fiktif', 'lead_time_days' => 4], rsSupplier('SUP-01')));
    expect($supplier->lead_time_days)->toBe(4);

    $item = inWorkspace($ws, fn () => rsItem('FRM-002'));
    $data = fn (array $extra) => [...$item->only(['code', 'name', 'base_unit', 'package_unit', 'package_size', 'has_expiry', 'rack', 'default_supplier_id', 'warehouse_id']), 'category' => $item->category->value, 'min_stock' => 40, ...$extra];

    expect(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data(['max_stock' => 30]), $item)))
        ->toThrow(BusinessRuleException::class, 'Stok maksimum');

    $saved = asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle($data([]), $item));
    expect($saved->max_stock)->toBe(100);
});
