<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SimRole;
use App\Enums\StockTransferStatus;
use App\Livewire\Simulation\Logistics\DistributionIndex;
use App\Livewire\Simulation\Logistics\ItemIndex;
use App\Livewire\Simulation\Logistics\ReceiptIndex;
use App\Livewire\Simulation\Logistics\ReceiveOrder;
use App\Livewire\Simulation\Logistics\StockCard;
use App\Livewire\Simulation\Logistics\StockIndex;
use App\Livewire\Simulation\Logistics\TransferShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockTransfer;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\StockLedger;
use Livewire\Livewire;

/**
 * Halaman inti U-05C (langkah 15-3): Data Barang & Pemasok, Stok + Kartu Stok, Penerimaan,
 * Permintaan & Distribusi, beserta cetaknya.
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

function logiBertugas(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function pageItemId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimItem::query()->where('code', $code)->value('id'));
}

function pageLocationId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimStockLocation::query()->where('code', $code)->value('id'));
}

function pageBalance(SimWorkspace $ws, string $item, string $location): int
{
    return inWorkspace($ws, fn () => app(StockLedger::class)->balance(SimItem::query()->where('code', $item)->first(), SimStockLocation::query()->where('code', $location)->first()));
}

it('menampilkan menu logistik dan data barang; petugas gudang hanya mengubah barang gudangnya', function () {
    logiBertugas($this->ws, SimRole::PharmacyWarehouse);

    $this->actingAs($this->student)->get(route('sim.logistics.items', $this->ws))
        ->assertOk()
        ->assertSee(['Logistik (U-05C)', 'Data Barang &amp; Pemasok', 'Kasa steril 16×16 cm', '1 box = 10 bungkus', 'Gudang Farmasi'], false);

    $page = Livewire::actingAs($this->student)->test(ItemIndex::class, ['workspace' => $this->ws])
        ->assertSee('Ubah Kasa steril 16×16 cm')
        ->assertDontSee('Ubah Kertas HVS A4 70 gram')
        ->call('openItem')
        ->assertSet('itemCategory', 'pharmacy')
        ->set('itemCode', 'bhp-016')->set('itemName', 'Plester luka')->set('itemCategory', 'bmhp')
        ->set('itemBaseUnit', 'lembar')->set('itemPackageUnit', 'box')->set('itemPackageSize', '100')->set('itemMinStock', '50')
        ->call('saveItem')
        ->assertHasNoErrors();

    expect(inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'BHP-016')->first()->warehouse->code))->toBe('GF');

    // Pemasok hanya oleh Petugas Pengadaan.
    $page->set('tab', 'pemasok')->assertSee('Data pemasok diubah oleh Petugas Pengadaan')->assertDontSee('Tambah pemasok');

    logiBertugas($this->ws, SimRole::Procurement);
    Livewire::actingAs($this->student)->test(ItemIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'pemasok')
        ->assertSee(['Tambah pemasok', 'CV Alkes Nusantara Fiktif'])
        ->call('openSupplier')
        ->set('supplierCode', 'SUP-04')->set('supplierName', 'UD Contoh Fiktif')
        ->call('saveSupplier')
        ->assertHasNoErrors()
        ->assertSee('UD Contoh Fiktif');
});

it('menampilkan stok per lokasi dan bets dengan peringatan, serta kartu stok yang bisa dicetak', function () {
    logiBertugas($this->ws, SimRole::RequestingUnit);

    Livewire::actingAs($this->student)->test(StockIndex::class, ['workspace' => $this->ws])
        ->assertSee(['KSA-2611A', 'KSA-2702B', 'Kedaluwarsa ≤ 90 hari', 'Ada bets kedaluwarsa', 'Di bawah minimum', 'Dalam perjalanan'])
        ->set('warning', 'below_min')
        ->assertSee('Cairan infus NaCl 0,9% 500 ml')
        ->assertDontSee('Kasa steril 16×16 cm');

    $kasa = pageItemId($this->ws, 'BHP-001');

    Livewire::actingAs($this->student)->withQueryParams(['lokasi' => 'IGD'])->test(StockCard::class, ['workspace' => $this->ws, 'item' => $kasa])
        ->assertSee(['Kartu stok IGD', 'Terima dari gudang', 'PMT-0001', 'Perawatan luka (simulasi)'])
        ->assertSet('location', 'IGD');

    $this->actingAs($this->student)->get(route('sim.logistics.card.print', [$this->ws, $kasa, 'lokasi' => 'GF']))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Kartu Stok', 'Saldo awal', 'Saldo akhir']);
});

it('menerima barang lewat formulir per kemasan dan mencetak bukti penerimaan dengan sisa pesanan', function () {
    logiBertugas($this->ws, SimRole::PharmacyWarehouse);
    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0001')->first());

    Livewire::actingAs($this->student)->test(ReceiptIndex::class, ['workspace' => $this->ws])
        ->assertSee(['PO-0001', 'CV Alkes Nusantara Fiktif', 'Terima barang']);

    Livewire::actingAs($this->student)->test(ReceiveOrder::class, ['workspace' => $this->ws, 'order' => $order->id])
        ->assertSee('Simpan penerimaan')
        ->assertCount('entries', 2)
        ->set('entries.0.unit', 'package')
        ->set('entries.0.delivered', '10')
        ->set('entries.0.accepted', '10')
        ->set('entries.0.batch_number', 'KSA-2712C')
        ->set('entries.0.expires_on', '2027-12-31')
        ->set('deliveryNote', 'SJ-0021')
        ->call('receive')
        ->assertHasNoErrors()
        ->assertSee(['PNR-0001', 'Cetak bukti penerimaan']);

    expect(pageBalance($this->ws, 'BHP-001', 'GF'))->toBe(120)
        ->and($order->refresh()->status->value)->toBe('partial');

    $receiptId = inWorkspace($this->ws, fn () => $order->receipts()->value('id'));
    $this->actingAs($this->student)->get(route('sim.logistics.receipt.print', [$this->ws, $receiptId]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Bukti Penerimaan Barang', 'PNR-0001', 'KSA-2712C', 'Sisa pesanan PO-0001 setelah penerimaan ini', 'SJ-0021']);

    // Petugas Gudang Umum hanya melihat pesanan Gudang Farmasi, tanpa formulir terima.
    logiBertugas($this->ws, SimRole::GeneralWarehouse);
    Livewire::actingAs($this->student)->test(ReceiveOrder::class, ['workspace' => $this->ws, 'order' => $order->id])
        ->assertDontSee('Simpan penerimaan')
        ->assertSee('Petugas Gudang Farmasi');
});

it('menjalankan permintaan → persetujuan → kirim → terima lewat layar: gudang 90, IGD 35', function () {
    logiBertugas($this->ws, SimRole::PharmacyWarehouse);
    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0001')->first());
    Livewire::actingAs($this->student)->test(ReceiveOrder::class, ['workspace' => $this->ws, 'order' => $order->id])
        ->set('entries.0.delivered', '100')->set('entries.0.accepted', '100')
        ->set('entries.0.batch_number', 'KSA-2712C')->set('entries.0.expires_on', '2027-12-31')
        ->call('receive');

    logiBertugas($this->ws, SimRole::RequestingUnit);
    Livewire::actingAs($this->student)->test(DistributionIndex::class, ['workspace' => $this->ws])
        ->call('openRequest')
        ->set('requestDestination', (string) pageLocationId($this->ws, 'IGD'))
        ->set('requestSource', (string) pageLocationId($this->ws, 'GF'))
        ->set('requestLines.0.item_id', (string) pageItemId($this->ws, 'BHP-001'))
        ->set('requestLines.0.quantity', '3')
        ->set('requestLines.0.unit', 'package')
        ->call('submitRequest')
        ->assertHasNoErrors()
        ->assertSee('PMT-0004');

    $transfer = inWorkspace($this->ws, fn () => SimStockTransfer::query()->where('transfer_number', 'PMT-0004')->first());
    expect($transfer->lines()->value('requested_quantity'))->toBe(30);

    // Unit tidak bisa menyetujui; Pemberi Persetujuan menyetujui.
    Livewire::actingAs($this->student)->test(TransferShow::class, ['workspace' => $this->ws, 'transfer' => $transfer->id])
        ->assertDontSee('Setujui')->assertSee('Batalkan');

    logiBertugas($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(TransferShow::class, ['workspace' => $this->ws, 'transfer' => $transfer->id])
        ->assertSee(['Setujui', 'Tolak'])
        ->call('openApprove')
        ->call('approve')
        ->assertHasNoErrors();

    $this->actingAs($this->student)->get(route('sim.logistics.transfer.print', [$this->ws, $transfer->id]))->assertNotFound();

    logiBertugas($this->ws, SimRole::PharmacyWarehouse);
    Livewire::actingAs($this->student)->test(TransferShow::class, ['workspace' => $this->ws, 'transfer' => $transfer->id])
        ->call('openShip')
        ->assertSet('quantities', [$transfer->lines()->value('id') => '30'])
        ->call('ship')
        ->assertHasNoErrors()
        ->assertSee(['KSA-2611A', 'KSA-2702B', 'KSA-2712C']);

    expect(pageBalance($this->ws, 'BHP-001', 'GF'))->toBe(90)
        ->and(pageBalance($this->ws, 'BHP-001', 'IGD'))->toBe(5);

    Livewire::actingAs($this->student)->test(StockIndex::class, ['workspace' => $this->ws])->assertSee('PMT-0004');

    logiBertugas($this->ws, SimRole::RequestingUnit);
    Livewire::actingAs($this->student)->test(TransferShow::class, ['workspace' => $this->ws, 'transfer' => $transfer->id])
        ->call('openReceive')
        ->set('note', 'Diterima lengkap')
        ->call('receive')
        ->assertHasNoErrors();

    expect(pageBalance($this->ws, 'BHP-001', 'IGD'))->toBe(35)
        ->and($transfer->refresh()->status)->toBe(StockTransferStatus::Received);

    $this->actingAs($this->student)->get(route('sim.logistics.transfer.print', [$this->ws, $transfer->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Bukti Serah Terima Barang', 'PMT-0004', 'KSA-2712C', 'Diterima lengkap']);
});

it('mencatat pemakaian di unit lewat layar dan menolak isian yang salah', function () {
    logiBertugas($this->ws, SimRole::RequestingUnit);

    Livewire::actingAs($this->student)->test(DistributionIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'pemakaian')
        ->assertSee(['PKI-0011', 'Paket data'])
        ->call('openUsage')
        ->set('usageLocation', (string) pageLocationId($this->ws, 'IGD'))
        ->assertSee('Kasa steril 16×16 cm (stok layak 5 bungkus)')
        ->set('usageItem', (string) pageItemId($this->ws, 'BHP-001'))
        ->set('usageQuantity', '9')
        ->call('submitUsage')
        ->assertHasNoErrors()
        ->set('usageQuantity', '2')
        ->call('submitUsage')
        ->assertSee('PKI-0012');

    expect(pageBalance($this->ws, 'BHP-001', 'IGD'))->toBe(3);
});

it('membatasi menu logistik: peran U-01 dan Pimpinan ditolak, dosen hanya membaca', function () {
    logiBertugas($this->ws, SimRole::FrontDesk);
    $this->actingAs($this->student)->get(route('sim.registration', $this->ws))->assertOk()->assertDontSee('Logistik (U-05C)');
    $this->actingAs($this->student)->get(route('sim.logistics.stock', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.logistics.card.print', [$this->ws, pageItemId($this->ws, 'BHP-001')]))->assertForbidden();

    logiBertugas($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.logistics.items', $this->ws))->assertForbidden();

    // Dosen pengampu membuka semua halaman logistik tanpa tombol ubah.
    foreach (['sim.logistics.items', 'sim.logistics.stock', 'sim.logistics.receipts', 'sim.logistics.distribution'] as $route) {
        $this->actingAs($this->lecturer)->get(route($route, $this->ws))->assertOk();
    }

    Livewire::actingAs($this->lecturer)->test(DistributionIndex::class, ['workspace' => $this->ws])->assertDontSee('Ajukan permintaan');
    Livewire::actingAs($this->lecturer)->test(ItemIndex::class, ['workspace' => $this->ws])->assertDontSee('Tambah barang');

    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0001')->value('id'));
    Livewire::actingAs($this->lecturer)->test(ReceiveOrder::class, ['workspace' => $this->ws, 'order' => $order])->assertDontSee('Simpan penerimaan');
});
