<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Logistics\DecideStockRequest;
use App\Actions\Simulation\Logistics\HoldStock;
use App\Actions\Simulation\Logistics\PrepareProcurementPlan;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\ReceiveStockTransfer;
use App\Actions\Simulation\Logistics\RequestStock;
use App\Actions\Simulation\Logistics\ShipStock;
use App\Enums\ProcurementPlanStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimRole;
use App\Enums\StockHoldReason;
use App\Enums\StockHoldStatus;
use App\Enums\StockOpnameStatus;
use App\Grading\AnswerKey;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Logistics\HoldIndex;
use App\Livewire\Simulation\Logistics\InventoryDashboard;
use App\Livewire\Simulation\Logistics\OpnameIndex;
use App\Livewire\Simulation\Logistics\OpnameShow;
use App\Livewire\Simulation\Logistics\ProcurementIndex;
use App\Livewire\Simulation\Logistics\ProcurementPlanShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimDemandProposal;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockOpname;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\InventoryReport;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\Logistics\StockLedger;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/**
 * Halaman lanjutan U-05C (langkah 15-5): Perencanaan & Pengadaan, Stok Opname, Retur & Penarikan,
 * Dasbor Persediaan, cetak/ekspor, kunci jawaban dosen, dan hasil kerja.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::PharmacyWarehouse]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::GeneralWarehouse, SimRole::RequestingUnit, SimRole::Procurement, SimRole::Approver, SimRole::Executive, SimRole::FrontDesk] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function advAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function advBatch(SimWorkspace $ws, string $item, string $location, string $batch): SimStockBatch
{
    return inWorkspace($ws, fn () => SimStockBatch::query()
        ->where('sim_item_id', SimItem::query()->where('code', $item)->value('id'))
        ->where('sim_stock_location_id', SimStockLocation::query()->where('code', $location)->value('id'))
        ->where('batch_number', $batch)
        ->firstOrFail());
}

function advBalance(SimWorkspace $ws, string $item, string $location): int
{
    return inWorkspace($ws, fn () => app(StockLedger::class)->balance(SimItem::query()->where('code', $item)->firstOrFail(), SimStockLocation::query()->where('code', $location)->firstOrFail()));
}

/** Bukti praktik lewat action: terima 100 kasa dari PO-0001, kirim 30 ke IGD, IGD menerima. */
function advPracticeFlow(SimWorkspace $ws): void
{
    asSimRole($ws, SimRole::PharmacyWarehouse, function () {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0001')->firstOrFail();
        $line = $order->lines->firstWhere('sim_item_id', SimItem::query()->where('code', 'BHP-001')->value('id'));
        app(ReceiveGoods::class)->handle($order, [['line_id' => $line->id, 'delivered' => 100, 'accepted' => 100, 'batch_number' => 'KSA-2712C', 'expires_on' => '2027-12-31']]);
    });

    $location = fn (string $code) => SimStockLocation::query()->where('code', $code)->firstOrFail();
    $transfer = asSimRole($ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle($location('IGD'), $location('GF'), [SimItem::query()->where('code', 'BHP-001')->value('id') => 30]));
    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer));
    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer));
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer));
}

it('menu mengikuti urutan dokumen; Pimpinan hanya membuka Dasbor Persediaan', function () {
    advAs($this->ws, SimRole::PharmacyWarehouse);
    $this->actingAs($this->student)->get(route('sim.logistics.procurement', $this->ws))
        ->assertOk()
        ->assertSeeInOrder(['Data Barang &amp; Pemasok', 'Perencanaan &amp; Pengadaan', 'Penerimaan', 'Stok', 'Permintaan &amp; Distribusi', 'Stok Opname', 'Retur &amp; Penarikan', 'Dasbor Persediaan'], false);

    advAs($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.logistics.dashboard', $this->ws))
        ->assertOk()
        ->assertSee(['Dasbor Persediaan', 'Laporan persediaan bulanan', 'Saldo per gudang', 'Distribusi per unit'])
        ->assertDontSee('Perencanaan &amp; Pengadaan', false)
        ->assertDontSee(route('sim.logistics.card', [$this->ws, inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'BHP-001')->value('id')), 'lokasi' => 'GF']));

    foreach (['sim.logistics.procurement', 'sim.logistics.opnames', 'sim.logistics.holds', 'sim.logistics.holds.print'] as $route) {
        $this->actingAs($this->student)->get(route($route, $this->ws))->assertForbidden();
    }
    $this->actingAs($this->student)->get(route('sim.logistics.monthly.export', [$this->ws, 'csv']))->assertOk();

    advAs($this->ws, SimRole::FrontDesk);
    $this->actingAs($this->student)->get(route('sim.logistics.dashboard', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.logistics.monthly.print', $this->ws))->assertForbidden();
});

it('usulan unit → rencana kebutuhan → ajukan → setujui → pesanan → tutup lewat layar, dengan cetak', function () {
    // Unit Pemakai mengusulkan kebutuhan Maret.
    advAs($this->ws, SimRole::RequestingUnit);
    Livewire::actingAs($this->student)->test(ProcurementIndex::class, ['workspace' => $this->ws])
        ->assertSet('month', '2027-03')
        ->call('openProposal')
        ->set('proposalUnit', (string) inWorkspace($this->ws, fn () => SimStockLocation::query()->where('code', 'IGD')->value('id')))
        ->set('proposalItem', (string) inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'FRM-002')->value('id')))
        ->set('proposalQuantity', '35')
        ->set('proposalNote', 'Perkiraan kunjungan IGD naik (simulasi)')
        ->call('saveProposal')
        ->assertHasNoErrors()
        ->assertSee(['Cairan infus', '35 botol', 'Perkiraan kunjungan IGD naik']);

    expect(inWorkspace($this->ws, fn () => SimDemandProposal::query()->count()))->toBe(1);

    // Petugas Pengadaan menyusun rencana; halaman rencana menampilkan rumus per barang.
    advAs($this->ws, SimRole::Procurement);
    Livewire::actingAs($this->student)->test(ProcurementIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'rencana')
        ->call('openPlan')
        ->set('planMonth', '2027-03')
        ->call('preparePlan')
        ->assertRedirect(route('sim.logistics.plan', [$this->ws, inWorkspace($this->ws, fn () => SimProcurementPlan::query()->value('id'))]));

    $plan = inWorkspace($this->ws, fn () => SimProcurementPlan::query()->with('lines.item')->firstOrFail());
    $infus = $plan->lines->first(fn ($line) => $line->item->code === 'FRM-002');

    $page = Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])
        ->assertSee(['RKB-0001', 'Cairan infus', 'max(4, 35) + 40 − 21', 'Ajukan'])
        ->set("edits.{$infus->id}.proposed_quantity", '60')
        ->call('submit');

    expect($plan->refresh()->status)->toBe(ProcurementPlanStatus::Draft); // alasan belum diisi

    $page->set("edits.{$infus->id}.adjust_reason", 'Dibulatkan ke kelipatan dus isi 20')->call('submit');
    expect($plan->refresh()->status)->toBe(ProcurementPlanStatus::Submitted)
        ->and($infus->refresh()->proposed_quantity)->toBe(60);

    // Pemberi Persetujuan menyetujui.
    advAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])
        ->assertDontSee('Hitung ulang')
        ->call('openApprove')
        ->set('decisionNote', 'Sesuai anggaran simulasi')
        ->call('approve');
    expect($plan->refresh()->status)->toBe(ProcurementPlanStatus::Approved);

    // Petugas Pengadaan membuat pesanan dari usulan kelompok pemasok + gudang cairan infus.
    advAs($this->ws, SimRole::Procurement);
    $groups = inWorkspace($this->ws, fn () => app(ProcurementPlanner::class)->orderSuggestions($plan->refresh()));
    $index = collect($groups)->search(fn ($group) => collect($group['lines'])->contains(fn ($line) => $line['item']->code === 'FRM-002'));

    Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])
        ->assertSee('Usulan pesanan')
        ->call('openOrder', $index)
        ->assertSet("orderLines.{$infus->sim_item_id}.quantity", '60')
        ->call('createOrder')
        ->assertSee('PO-0004');

    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0004')->firstOrFail());
    expect($order->sim_procurement_plan_id)->toBe($plan->id);

    $this->actingAs($this->student)->get(route('sim.logistics.plan.print', [$this->ws, $plan->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Usulan Kebutuhan Barang', 'RKB-0001', 'Dibulatkan ke kelipatan dus isi 20', 'Perkiraan kunjungan IGD naik']);
    $this->actingAs($this->student)->get(route('sim.logistics.order.print', [$this->ws, $order->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Surat Pesanan Barang', 'PO-0004', 'Rencana kebutuhan RKB-0001']);

    // Tutup pesanan dari tab Pesanan.
    Livewire::actingAs($this->student)->test(ProcurementIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'pesanan')
        ->assertSee(['PO-0004', 'dari RKB-0001'])
        ->call('openClose', $order->id)
        ->set('closeReason', 'Pemasok kehabisan stok (simulasi)')
        ->call('closeOrder');
    expect($order->refresh()->status)->toBe(PurchaseOrderStatus::Closed);
});

it('stok opname lewat layar: hitung, alasan selisih, setujui, berita acara', function () {
    advAs($this->ws, SimRole::PharmacyWarehouse);
    $gf = inWorkspace($this->ws, fn () => SimStockLocation::query()->where('code', 'GF')->value('id'));

    Livewire::actingAs($this->student)->test(OpnameIndex::class, ['workspace' => $this->ws])
        ->call('openStart')
        ->assertSet('startLocation', (string) $gf)
        ->call('start')
        ->assertRedirect();

    $opname = inWorkspace($this->ws, fn () => SimStockOpname::query()->with('lines.batch')->firstOrFail());
    $kasa = $opname->lines->first(fn ($line) => $line->batch->batch_number === 'KSA-2611A');

    $page = Livewire::actingAs($this->student)->test(OpnameShow::class, ['workspace' => $this->ws, 'opname' => $opname->id])
        ->assertSee(['OPN-0001', 'Gudang Farmasi', 'KSA-2611A'])
        ->call('fillMatching')
        ->set("counts.{$kasa->id}.physical_quantity", '6')
        ->assertSee('-2')
        ->call('submit');
    expect($opname->refresh()->status)->toBe(StockOpnameStatus::Counting); // alasan belum diisi

    $page->set("counts.{$kasa->id}.difference_reason", '2 bungkus basah terkena rembesan atap')->call('submit');
    expect($opname->refresh()->status)->toBe(StockOpnameStatus::Submitted);

    advAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(OpnameShow::class, ['workspace' => $this->ws, 'opname' => $opname->id])
        ->assertDontSee('Simpan hitungan')
        ->call('openApprove')
        ->call('approve')
        ->assertSee('Saldo setelah koreksi');

    expect($opname->refresh()->status)->toBe(StockOpnameStatus::Approved)
        ->and(advBalance($this->ws, 'BHP-001', 'GF'))->toBe(18);

    $this->actingAs($this->student)->get(route('sim.logistics.opname.print', [$this->ws, $opname->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Berita Acara Stok Opname', 'OPN-0001', '2 bungkus basah terkena rembesan atap', 'Koreksi stok disetujui']);
});

it('retur & penarikan: pemberitahuan tiruan, tahan, retur, pemusnahan dengan persetujuan, dan bukti cetak', function () {
    advAs($this->ws, SimRole::PharmacyWarehouse);
    $recalledGf = advBatch($this->ws, 'BHP-003', 'GF', 'SRT-2603R');
    $recalledIgd = advBatch($this->ws, 'BHP-003', 'IGD', 'SRT-2603R');
    $expired = advBatch($this->ws, 'BHP-002', 'GF', 'SPT-2512X');

    $page = Livewire::actingAs($this->student)->test(HoldIndex::class, ['workspace' => $this->ws])
        ->assertSee(['TARIK-SUP02-01', 'Masih ada di', 'Bets kedaluwarsa yang belum ditahan', 'SPT-2512X'])
        ->assertSeeHtml('wire:click="openHoldBatch('.$recalledGf->id.')"')
        ->assertDontSeeHtml('wire:click="openHoldBatch('.$recalledIgd->id.')"') // IGD ditahan Unit Pemakai
        ->call('openHoldBatch', $recalledGf->id)
        ->assertSet('holdReason', 'recalled')
        ->assertSet('holdCause', 'Pemberitahuan penarikan TARIK-SUP02-01')
        ->call('hold')
        ->call('openHoldBatch', $expired->id)
        ->assertSet('holdReason', 'expired')
        ->set('holdCause', 'Kedaluwarsa sejak Desember')
        ->call('hold');

    advAs($this->ws, SimRole::RequestingUnit);
    Livewire::actingAs($this->student)->test(HoldIndex::class, ['workspace' => $this->ws])
        ->call('openHoldBatch', $recalledIgd->id)
        ->call('hold')
        ->assertSee('Bets ini sudah tidak ada di gudang maupun unit.')
        ->assertSee('Tidak ada bets kedaluwarsa di gudang maupun unit.');

    expect(inWorkspace($this->ws, fn () => SimStockHold::query()->pluck('hold_number')->all()))->toBe(['TTH-0001', 'TTH-0002', 'TTH-0003'])
        ->and(advBalance($this->ws, 'BHP-003', 'KRT'))->toBe(70);

    [$holdGf, $holdExpired, $holdIgd] = inWorkspace($this->ws, fn () => SimStockHold::query()->orderBy('id')->get()->all());

    // Retur bets ditarik ke pemasok; pemasok terisi dari pemberitahuan penarikan.
    advAs($this->ws, SimRole::PharmacyWarehouse);
    $page = Livewire::actingAs($this->student)->test(HoldIndex::class, ['workspace' => $this->ws])
        ->call('openReturn', $holdGf->id)
        ->assertSet('returnSupplier', (string) inWorkspace($this->ws, fn () => SimSupplier::query()->where('code', 'SUP-02')->value('id')))
        ->call('returnStock')
        ->call('openDisposal', $holdExpired->id)
        ->set('note', 'Dimusnahkan oleh pihak ketiga berizin (simulasi)')
        ->call('requestDisposal');

    expect($holdGf->refresh()->status)->toBe(StockHoldStatus::Returned)
        ->and($holdGf->follow_up_number)->toBe('RTR-0001')
        ->and($holdExpired->refresh()->status)->toBe(StockHoldStatus::DisposalRequested);

    advAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(HoldIndex::class, ['workspace' => $this->ws])
        ->assertDontSee('Ajukan musnah')
        ->call('openApproveDisposal', $holdExpired->id)
        ->call('approveDisposal');
    expect($holdExpired->refresh()->follow_up_number)->toBe('MUS-0001');

    $this->actingAs($this->student)->get(route('sim.logistics.hold.print', [$this->ws, $holdGf->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Bukti Retur Barang ke Pemasok', 'RTR-0001', 'SRT-2603R']);
    $this->actingAs($this->student)->get(route('sim.logistics.hold.print', [$this->ws, $holdExpired->id]))
        ->assertOk()->assertSee(['Berita Acara Pemusnahan Barang', 'MUS-0001', 'Dimusnahkan oleh pihak ketiga berizin']);
    $this->actingAs($this->student)->get(route('sim.logistics.hold.print', [$this->ws, $holdIgd->id]))->assertNotFound();
    $this->actingAs($this->student)->get(route('sim.logistics.holds.print', $this->ws))
        ->assertOk()->assertSee(['Daftar Stok Tertahan dan Tindak Lanjut', 'TTH-0001', 'TTH-0003', 'RTR-0001', 'MUS-0001']);
});

it('dasbor dan laporan bulanan: tabel, cetak, dan ekspor menghasilkan angka yang sama dengan kartu stok', function () {
    advPracticeFlow($this->ws);
    advAs($this->ws, SimRole::Procurement);

    $rows = inWorkspace($this->ws, fn () => app(InventoryReport::class)->monthly(CarbonImmutable::parse('2027-02-01')));
    $kasa = collect($rows)->first(fn ($row) => $row['item']->code === 'BHP-001' && $row['location']->code === 'GF');
    expect($kasa['closing'])->toBe(90);

    Livewire::actingAs($this->student)->test(InventoryDashboard::class, ['workspace' => $this->ws])
        ->assertSet('month', '2027-02')
        ->assertSee(['Rp750.000', 'Kasa steril 16×16 cm', 'Bangsal Melati', 'semua gudang'])
        ->set('location', 'IGD')
        ->assertSee('Februari 2027 · IGD')
        ->assertDontSee('semua gudang ·');

    $csv = $this->actingAs($this->student)->get(route('sim.logistics.monthly.export', [$this->ws, 'csv', 'bulan' => '2027-02']))->assertOk()->streamedContent();
    expect($csv)->toContain('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->and($csv)->toContain('Laporan persediaan bulanan')
        ->and($csv)->toContain('Februari 2027');

    $kasaLine = collect(explode("\n", $csv))->first(fn ($line) => str_contains($line, 'Gudang Farmasi') && str_contains($line, 'BHP-001'));
    // Kolom: lokasi, kode, nama, satuan, saldo awal, masuk, keluar, saldo akhir (pemisah titik koma).
    expect(array_slice(str_getcsv($kasaLine, ';', '"', ''), 4, 4))->toBe([(string) $kasa['opening'], (string) $kasa['in'], (string) $kasa['out'], '90'])
        ->and($kasa['in'])->toBe(100);

    $this->actingAs($this->student)->get(route('sim.logistics.monthly.export', [$this->ws, 'xlsx', 'bulan' => '2027-02', 'lokasi' => 'IGD']))->assertOk()->assertDownload();
    $this->actingAs($this->student)->get(route('sim.logistics.monthly.print', [$this->ws, 'bulan' => '2027-02', 'lokasi' => 'IGD']))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Laporan Persediaan Bulanan', 'Februari 2027 · IGD', 'Kasa steril 16×16 cm']);
});

it('kunci jawaban U-05C menyandingkan hasil kerja; hasil kerja menghitung kegiatan logistik', function () {
    // Baris Tahap 2 saja; baris pengembangan Tahap 3 diuji di LogisticsAssetTemperaturePagesTest.
    $tahap2 = fn (array $row) => ! in_array($row['key'], ['u05c.reorder_plan', 'u05c.supplier_evaluation', 'trap.temperature_excursion', 'u05c.asset_receipt', 'trap.damaged_asset', 'u05c.depreciation_posted'], true);
    $statuses = fn () => collect((new AnswerKey($this->ws->refresh()))->checks())->where('unit', 'U-05C')->filter($tahap2)->pluck('status', 'title')->all();

    expect($statuses())->toBe([
        'Penerimaan Kasa steril 16×16 cm dari PO-0001' => 'pending',
        'Distribusi Kasa steril 16×16 cm Gudang Farmasi → IGD' => 'pending',
        'Saldo Kasa steril 16×16 cm setelah praktik' => 'pending',
        'Jebakan: bets kedaluwarsa' => 'pending',
        'Jebakan: bets ditarik pemasok' => 'pending',
        'Barang di bawah stok minimum: Cairan infus NaCl 0,9% 500 ml' => 'pending',
    ]);

    advPracticeFlow($this->ws);
    asSimRole($this->ws, SimRole::PharmacyWarehouse, function () {
        foreach ([['BHP-002', 'SPT-2512X', 30, 'expired'], ['BHP-003', 'SRT-2603R', 50, 'recalled']] as [$item, $batch, $qty, $reason]) {
            app(HoldStock::class)->handle(
                SimStockBatch::query()->where('batch_number', $batch)->whereHas('location', fn ($q) => $q->where('code', 'GF'))->firstOrFail(),
                $qty, StockHoldReason::from($reason), 'Ditemukan saat pemeriksaan rak (simulasi)');
        }
    });

    // Bets ditarik masih ada di IGD → belum sesuai.
    expect($statuses()['Jebakan: bets ditarik pemasok'])->toBe('mismatch');

    asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(HoldStock::class)->handle(
        SimStockBatch::query()->where('batch_number', 'SRT-2603R')->whereHas('location', fn ($q) => $q->where('code', 'IGD'))->firstOrFail(),
        20, StockHoldReason::Recalled, 'Pemberitahuan penarikan TARIK-SUP02-01'));
    asSimRole($this->ws, SimRole::Procurement, fn () => app(PrepareProcurementPlan::class)->handle(CarbonImmutable::parse('2027-03-01')));

    $rows = collect((new AnswerKey($this->ws->refresh()))->checks())->where('unit', 'U-05C')->filter($tahap2)->keyBy('title');
    expect($rows->pluck('status')->unique()->values()->all())->toBe(['match'])
        ->and($rows['Saldo Kasa steril 16×16 cm setelah praktik']['actual'])->toBe('GF 90, IGD 35 · kartu stok cocok')
        ->and($rows['Jebakan: bets ditarik pemasok']['actual'])->toContain('TTH-0002')->toContain('tidak tersisa di gudang/unit');

    $outputs = collect((new WorkSummary($this->ws))->outputs())->pluck('value', 'label');
    expect($outputs['Barang diterima (U-05C)'])->toBe(1)
        ->and($outputs['Distribusi diterima unit (U-05C)'])->toBe(1)
        ->and($outputs['Koreksi stok disetujui (U-05C)'])->toBe(0);
});

it('dosen pengampu membaca semua halaman lanjutan tanpa tombol ubah', function () {
    foreach (['sim.logistics.procurement', 'sim.logistics.opnames', 'sim.logistics.holds', 'sim.logistics.dashboard', 'sim.logistics.holds.print', 'sim.logistics.monthly.print'] as $route) {
        $this->actingAs($this->lecturer)->get(route($route, $this->ws))->assertOk();
    }

    Livewire::actingAs($this->lecturer)->test(ProcurementIndex::class, ['workspace' => $this->ws])->assertDontSee('Tambah usulan');
    Livewire::actingAs($this->lecturer)->test(ProcurementIndex::class, ['workspace' => $this->ws, 'tab' => 'rencana'])->assertDontSee('Susun rencana kebutuhan');
    Livewire::actingAs($this->lecturer)->test(OpnameIndex::class, ['workspace' => $this->ws])->assertDontSee('Mulai opname');
    Livewire::actingAs($this->lecturer)->test(HoldIndex::class, ['workspace' => $this->ws])->assertDontSee('Tahan stok ke Area Karantina')->assertDontSeeHtml('openHoldBatch(');
});
