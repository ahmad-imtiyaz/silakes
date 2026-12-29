<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Logistics\DecideStockRequest;
use App\Actions\Simulation\Logistics\ReceiveStockTransfer;
use App\Actions\Simulation\Logistics\RequestStock;
use App\Actions\Simulation\Logistics\ShipStock;
use App\Enums\ProcurementPlanKind;
use App\Enums\SimRole;
use App\Enums\SupplierEvaluationStatus;
use App\Livewire\Simulation\Logistics\DistributionIndex;
use App\Livewire\Simulation\Logistics\ItemIndex;
use App\Livewire\Simulation\Logistics\OpnameIndex;
use App\Livewire\Simulation\Logistics\OpnameShow;
use App\Livewire\Simulation\Logistics\ProcurementIndex;
use App\Livewire\Simulation\Logistics\ProcurementPlanShow;
use App\Livewire\Simulation\Logistics\ReceiveOrder;
use App\Livewire\Simulation\Logistics\ScanIndex;
use App\Livewire\Simulation\Logistics\SupplierEvaluationIndex;
use App\Livewire\Simulation\Logistics\SupplierEvaluationShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockOpname;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/**
 * Tampilan U-05C pengembangan (langkah 22-3): tab Pemesanan ulang, Evaluasi Pemasok (+ cetak), Pindai Kode Batang,
 * cetak label, kolom pindai di Penerimaan/Pemakaian/Opname, isian stok maksimum dan waktu tunggu.
 * Rancangan: docs/erd/18-u05c-pengembangan.md (angka kunci buatan sendiri).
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

function ldvAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function ldvId(SimWorkspace $ws, string $model, string $code): int
{
    return inWorkspace($ws, fn () => $model::query()->where('code', $code)->value('id'));
}

it('menu memuat Pindai Kode Batang dan Evaluasi Pemasok setelah delapan menu dokumen', function () {
    ldvAs($this->ws, SimRole::PharmacyWarehouse);
    $this->actingAs($this->student)->get(route('sim.logistics.scan', $this->ws))
        ->assertOk()
        ->assertSeeInOrder(['Data Barang &amp; Pemasok', 'Dasbor Persediaan', 'Pindai Kode Batang', 'Evaluasi Pemasok'], false)
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');

    $this->actingAs($this->student)->get(route('sim.logistics.evaluations', $this->ws))->assertOk()->assertSee('CV Alkes');

    ldvAs($this->ws, SimRole::FrontDesk);
    foreach (['sim.logistics.scan', 'sim.logistics.evaluations', 'sim.logistics.labels.items', 'sim.logistics.labels.batches'] as $route) {
        $this->actingAs($this->student)->get(route($route, $this->ws))->assertForbidden();
    }
});

it('tab Pemesanan ulang menampilkan titik pesan ulang lalu menyusun usulan RPU- lewat alur rencana', function () {
    ldvAs($this->ws, SimRole::Procurement);
    Livewire::actingAs($this->student)->test(ProcurementIndex::class, ['workspace' => $this->ws, 'tab' => 'ulang'])
        ->assertSee(['Titik pesan ulang per barang', 'Cairan infus NaCl', 'Mencapai titik pesan ulang', 'Susun usulan pemesanan ulang'])
        ->call('prepareReorder')
        ->assertRedirect();

    $plan = inWorkspace($this->ws, fn () => SimProcurementPlan::query()->with('lines.item')->where('kind', ProcurementPlanKind::Reorder->value)->firstOrFail());
    $infus = $plan->lines->first(fn ($line) => $line->item->code === 'FRM-002');

    expect($plan->plan_number)->toStartWith('RPU-')
        ->and($infus->reorder_point)->toBe(41)
        ->and($infus->proposed_quantity)->toBe(79);

    Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])
        ->assertSee(['Usulan Pemesanan Ulang', $plan->plan_number, 'Titik pesan ulang', 'Dalam proses']);

    // Rencana kebutuhan bulanan tidak ikut tab ini, dan usulan ulang tidak muncul di tab Rencana kebutuhan.
    Livewire::actingAs($this->student)->test(ProcurementIndex::class, ['workspace' => $this->ws, 'tab' => 'rencana'])
        ->assertDontSee($plan->plan_number);

    $this->actingAs($this->student)->get(route('sim.logistics.plan.print', [$this->ws, $plan->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Usulan Pemesanan Ulang', $plan->plan_number]);
});

it('pesanan memuat tanggal janji datang dari waktu tunggu pemasok', function () {
    ldvAs($this->ws, SimRole::Procurement);
    Livewire::actingAs($this->student)->test(ProcurementIndex::class, ['workspace' => $this->ws, 'tab' => 'ulang'])->call('prepareReorder');
    $plan = inWorkspace($this->ws, fn () => SimProcurementPlan::query()->where('kind', ProcurementPlanKind::Reorder->value)->firstOrFail());

    Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])->call('submit');
    ldvAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])->call('openApprove')->call('approve');
    expect($plan->refresh()->status->value)->toBe('approved');

    ldvAs($this->ws, SimRole::Procurement);
    $supplier = inWorkspace($this->ws, fn () => SimSupplier::query()->where('code', 'SUP-01')->firstOrFail());
    Livewire::actingAs($this->student)->test(ProcurementPlanShow::class, ['workspace' => $this->ws, 'plan' => $plan->id])
        ->call('openOrder', 0)
        ->set('orderSupplier', (string) $supplier->id)
        ->assertSet('orderExpectedAt', today()->addDays($supplier->lead_time_days)->toDateString())
        ->set('orderExpectedAt', '2027-02-25')
        ->call('createOrder')
        ->assertHasNoErrors();

    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->where('sim_procurement_plan_id', $plan->id)->firstOrFail());
    expect($order->expected_at->toDateString())->toBe('2027-02-25');

    $this->actingAs($this->student)->get(route('sim.logistics.order.print', [$this->ws, $order->id]))
        ->assertOk()->assertSee(['Janji datang', '25 Feb 2027']);
});

it('evaluasi pemasok lewat layar: susun, rekomendasi beralasan, ajukan, setujui, cetak', function () {
    ldvAs($this->ws, SimRole::Procurement);
    $supplierId = ldvId($this->ws, SimSupplier::class, 'SUP-02');

    Livewire::actingAs($this->student)->test(SupplierEvaluationIndex::class, ['workspace' => $this->ws])
        ->assertSee(['E-1', 'Ketepatan waktu', '90,76'])
        ->call('openForm', $supplierId)
        ->call('prepare')
        ->assertRedirect();

    $evaluation = inWorkspace($this->ws, fn () => SimSupplierEvaluation::query()->firstOrFail());
    expect($evaluation->evaluation_number)->toBe('EVP-0001')
        ->and((float) $evaluation->score)->toBe(90.76);

    $page = Livewire::actingAs($this->student)->test(SupplierEvaluationShow::class, ['workspace' => $this->ws, 'evaluation' => $evaluation->id])
        ->assertSee(['EVP-0001', 'CV Alkes', 'Baik', 'PO-H00'])
        ->set('recommendation', 'coach')
        ->call('submit');
    expect($evaluation->refresh()->status)->toBe(SupplierEvaluationStatus::Draft); // alasan beda dari saran belum diisi

    $page->set('reason', 'Satu pengiriman terlambat; minta jadwal kirim tertulis.')->call('submit');
    expect($evaluation->refresh()->status)->toBe(SupplierEvaluationStatus::Submitted);

    ldvAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(SupplierEvaluationShow::class, ['workspace' => $this->ws, 'evaluation' => $evaluation->id])
        ->call('openDecision', 'approve')
        ->call('approve');
    expect($evaluation->refresh()->status)->toBe(SupplierEvaluationStatus::Approved);

    $this->actingAs($this->student)->get(route('sim.logistics.evaluation.print', [$this->ws, $evaluation->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'EVP-0001', 'CV Alkes', '90,76', 'Satu pengiriman terlambat']);
});

it('pindai kode batang menampilkan barang, bets, penarikan, dan kode yang tidak dikenal', function () {
    ldvAs($this->ws, SimRole::PharmacyWarehouse);

    Livewire::actingAs($this->student)->test(ScanIndex::class, ['workspace' => $this->ws])
        ->assertSee('Belum ada kode yang dipindai')
        ->set('code', ' bhp-001 ')
        ->call('scan')
        ->assertSet('scanned', 'BHP-001')
        ->assertSet('code', '')
        ->assertSee(['Label barang', 'KSA-2611A', 'KSA-2702B', 'Gudang Farmasi', 'Kode batang BHP-001'])
        ->call('scanSample', 'BHP-003/SRT-2603R')
        ->assertSee(['Label bets', 'SRT-2603R', 'Pemberitahuan penarikan TARIK-SUP02-01', 'IGD'])
        ->call('scanSample', 'BHP-002/SPT-2512X')
        ->assertSee('Kedaluwarsa')
        ->set('code', 'XYZ-999')
        ->call('scan')
        ->assertSee('tidak ditemukan di ruang ini');
});

it('cetak label barang dan bets memuat label simulasi dan kode batang, dengan saringan', function () {
    ldvAs($this->ws, SimRole::GeneralWarehouse);
    $gu = ldvId($this->ws, SimStockLocation::class, 'GU');

    $this->actingAs($this->student)->get(route('sim.logistics.labels.items', [$this->ws, 'kategori' => 'general']))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Label Barang', 'SIMULASI', 'UMM-001', 'Kode batang UMM-001'])
        ->assertDontSee('BHP-001');

    $this->actingAs($this->student)->get(route('sim.logistics.labels.batches', [$this->ws, 'lokasi' => $gu]))
        ->assertOk()
        ->assertSee(['Label Bets', 'UMM-001/AWAL-1', 'UMM-001/AWAL-2', 'Tanpa kedaluwarsa'])
        ->assertDontSee('BHP-001/KSA-2611A');

    $this->actingAs($this->lecturer)->get(route('sim.logistics.labels.batches', $this->ws))->assertOk()->assertSee('BHP-001/KSA-2611A');
});

it('pindai di penerimaan mencocokkan barang dengan pesanan dan mengisi nomor bets', function () {
    ldvAs($this->ws, SimRole::PharmacyWarehouse);
    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0001')->firstOrFail());
    $kasaLine = $order->lines->firstWhere('sim_item_id', ldvId($this->ws, SimItem::class, 'BHP-001'));

    $page = Livewire::actingAs($this->student)->test(ReceiveOrder::class, ['workspace' => $this->ws, 'order' => $order->id])
        ->set('scanCode', 'BHP-001/KSA-2712C')
        ->call('scan')
        ->assertSet('highlightLineId', $kasaLine->id)
        ->assertSee(['cocok dengan pesanan', 'Nomor bets KSA-2712C diisikan']);

    $entry = collect($page->get('entries'))->firstWhere('line_id', $kasaLine->id);
    expect($entry['batch_number'])->toBe('KSA-2712C');

    $page->set('scanCode', 'FRM-001')
        ->call('scan')
        ->assertSet('highlightLineId', null)
        ->assertSee('tidak ada di pesanan PO-0001');
});

it('pindai di pemakaian memilih barang dan memperingatkan bets yang bukan giliran FEFO', function () {
    $location = fn (string $code) => SimStockLocation::query()->where('code', $code)->firstOrFail();
    $transfer = asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle($location('IGD'), $location('GF'), [SimItem::query()->where('code', 'BHP-001')->value('id') => 12]));
    asSimRole($this->ws, SimRole::Approver, fn () => app(DecideStockRequest::class)->approve($transfer));
    asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(ShipStock::class)->handle($transfer));
    asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(ReceiveStockTransfer::class)->handle($transfer));

    ldvAs($this->ws, SimRole::RequestingUnit);
    $igd = ldvId($this->ws, SimStockLocation::class, 'IGD');
    $kasa = ldvId($this->ws, SimItem::class, 'BHP-001');

    Livewire::actingAs($this->student)->test(DistributionIndex::class, ['workspace' => $this->ws, 'tab' => 'pemakaian'])
        ->call('openUsage')
        ->set('usageLocation', (string) $igd)
        ->set('usageScan', 'BHP-001/KSA-2702B')
        ->call('scanUsage')
        ->assertSet('usageItem', (string) $kasa)
        ->assertSee(['bukan giliran pertama', 'ambil dulu bets KSA-2611A'])
        ->set('usageScan', 'BHP-001/KSA-2611A')
        ->call('scanUsage')
        ->assertSee('sesuai urutan FEFO/FIFO')
        ->set('usageScan', 'BHP-003/SRT-2603R')
        ->call('scanUsage')
        ->assertSee('punya pemberitahuan penarikan TARIK-SUP02-01')
        ->set('usageScan', 'FRM-001')
        ->call('scanUsage')
        ->assertSee('tidak punya stok layak di IGD');
});

it('pindai di stok opname menambah hitungan fisik per bets', function () {
    ldvAs($this->ws, SimRole::PharmacyWarehouse);
    Livewire::actingAs($this->student)->test(OpnameIndex::class, ['workspace' => $this->ws])->call('openStart')->call('start');
    $opname = inWorkspace($this->ws, fn () => SimStockOpname::query()->with(['lines.batch', 'lines.item'])->firstOrFail());
    $kasa = $opname->lines->first(fn ($line) => $line->batch->batch_number === 'KSA-2611A');
    $infus = $opname->lines->first(fn ($line) => $line->item->code === 'FRM-002');

    $page = Livewire::actingAs($this->student)->test(OpnameShow::class, ['workspace' => $this->ws, 'opname' => $opname->id])
        ->assertSee('Pindai untuk menghitung')
        ->set('scanCode', 'BHP-001/KSA-2611A')->call('scan')
        ->set('scanCode', 'BHP-001/KSA-2611A')->call('scan')
        ->assertSet("counts.{$kasa->id}.physical_quantity", '2')
        ->assertSet('scannedLineId', $kasa->id)
        ->set('scanCode', 'BHP-001')->call('scan')
        ->assertSee('punya 2 bets di lokasi ini')
        ->set('scanCode', 'FRM-002')->call('scan')
        ->assertSet("counts.{$infus->id}.physical_quantity", '1')
        ->set('scanCode', 'UMM-001/AWAL-1')->call('scan')
        ->assertSee('tidak ada di daftar opname');

    // Penyetuju tidak melihat kolom pindai.
    ldvAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(OpnameShow::class, ['workspace' => $this->ws, 'opname' => $opname->id])->assertDontSee('Pindai untuk menghitung');
    unset($page);
});

it('stok maksimum dan waktu tunggu pemasok bisa diisi; halaman stok menunjuk ke pemesanan ulang', function () {
    ldvAs($this->ws, SimRole::PharmacyWarehouse);
    $kasa = ldvId($this->ws, SimItem::class, 'BHP-001');

    Livewire::actingAs($this->student)->test(ItemIndex::class, ['workspace' => $this->ws])
        ->assertSee('Cetak label barang')
        ->call('openItem', $kasa)
        ->set('itemMaxStock', '150')
        ->call('saveItem')
        ->assertHasNoErrors();
    expect(inWorkspace($this->ws, fn () => SimItem::query()->find($kasa)->max_stock))->toBe(150);

    ldvAs($this->ws, SimRole::Procurement);
    $supplier = ldvId($this->ws, SimSupplier::class, 'SUP-03');
    Livewire::actingAs($this->student)->test(ItemIndex::class, ['workspace' => $this->ws, 'tab' => 'pemasok'])
        ->assertSee('Waktu tunggu')
        ->call('openSupplier', $supplier)
        ->set('supplierLeadTime', '4')
        ->call('saveSupplier')
        ->assertHasNoErrors();
    expect(inWorkspace($this->ws, fn () => SimSupplier::query()->find($supplier)->lead_time_days))->toBe(4);

    ldvAs($this->ws, SimRole::PharmacyWarehouse);
    $this->actingAs($this->student)->get(route('sim.logistics.stock', $this->ws))
        ->assertOk()
        ->assertSee(['Mencapai titik pesan ulang', 'Cetak label bets', route('sim.logistics.procurement', [$this->ws, 'tab' => 'ulang'])], false);
});

it('dosen membaca halaman pengembangan tanpa tombol ubah', function () {
    foreach (['sim.logistics.scan', 'sim.logistics.evaluations', 'sim.logistics.labels.items'] as $route) {
        $this->actingAs($this->lecturer)->get(route($route, $this->ws))->assertOk();
    }

    Livewire::actingAs($this->lecturer)->test(ProcurementIndex::class, ['workspace' => $this->ws, 'tab' => 'ulang'])
        ->assertSee('Titik pesan ulang per barang')
        ->assertDontSee('Susun usulan pemesanan ulang');
    Livewire::actingAs($this->lecturer)->test(SupplierEvaluationIndex::class, ['workspace' => $this->ws])
        ->assertDontSeeHtml('openForm(');
});
