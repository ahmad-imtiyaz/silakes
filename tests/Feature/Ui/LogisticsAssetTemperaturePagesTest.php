<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Logistics\DecideAssetDisposal;
use App\Actions\Simulation\Logistics\DecideProcurementPlan;
use App\Actions\Simulation\Logistics\DecideSupplierEvaluation;
use App\Actions\Simulation\Logistics\HandleTemperatureExcursion;
use App\Actions\Simulation\Logistics\MoveAsset;
use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Actions\Simulation\Logistics\PrepareReorderPlan;
use App\Actions\Simulation\Logistics\PrepareSupplierEvaluation;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\RequestAssetDisposal;
use App\Actions\Simulation\Logistics\ReviseProcurementPlan;
use App\Actions\Simulation\Logistics\ReviseSupplierEvaluation;
use App\Actions\Simulation\Logistics\VerifyTemperatureExcursion;
use App\Enums\AssetDisposalReason;
use App\Enums\AssetDisposalStatus;
use App\Enums\AssetStatus;
use App\Enums\SimRole;
use App\Enums\StockHoldReason;
use App\Enums\StorageCondition;
use App\Enums\TemperatureExcursionStatus;
use App\Grading\AnswerKey;
use App\Grading\AnswerKeyCatalog;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Finance\CostSheetShow;
use App\Livewire\Simulation\Logistics\AssetIndex;
use App\Livewire\Simulation\Logistics\AssetShow;
use App\Livewire\Simulation\Logistics\InventoryDashboard;
use App\Livewire\Simulation\Logistics\ItemIndex;
use App\Livewire\Simulation\Logistics\ReceiveOrder;
use App\Livewire\Simulation\Logistics\ScanIndex;
use App\Livewire\Simulation\Logistics\TemperatureExcursionShow;
use App\Livewire\Simulation\Logistics\TemperatureIndex;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimDepreciationRun;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/**
 * Tampilan U-05C pengembangan (langkah 22-5): Pemantauan Suhu (+ penyimpangan, kartu suhu), Aset & Penyusutan
 * (+ mutasi, penghapusan, penetapan, cetak/ekspor), ringkasan dasbor, tarik penyusutan di lembar biaya, isian barang,
 * pindai aset, kunci jawaban dan kartu hasil kerja. Rancangan: docs/erd/18-u05c-pengembangan.md.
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

    foreach ([SimRole::GeneralWarehouse, SimRole::RequestingUnit, SimRole::Procurement, SimRole::Approver, SimRole::FinanceOfficer, SimRole::Executive, SimRole::FrontDesk] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function latpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function latpAsset(SimWorkspace $ws, string $name): SimAsset
{
    return inWorkspace($ws, fn () => SimAsset::query()->where('name', $name)->firstOrFail());
}

function latpLocation(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => (int) SimStockLocation::query()->where('code', $code)->value('id'));
}

function latpExcursion(SimWorkspace $ws, string $number = 'PSU-0001'): SimTemperatureExcursion
{
    return inWorkspace($ws, fn () => SimTemperatureExcursion::query()->where('excursion_number', $number)->firstOrFail());
}

it('menu memuat Pemantauan Suhu dan Aset & Penyusutan; peran di luar logistik ditolak', function () {
    latpAs($this->ws, SimRole::PharmacyWarehouse);
    $this->actingAs($this->student)->get(route('sim.logistics.temperature', $this->ws))
        ->assertOk()
        ->assertSeeInOrder(['Dasbor Persediaan', 'Pindai Kode Batang', 'Evaluasi Pemasok', 'Pemantauan Suhu', 'Aset &amp; Penyusutan'], false)
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Lemari pendingin Gudang Farmasi', 'Ruang simpan Gudang Farmasi']);
    $this->actingAs($this->student)->get(route('sim.logistics.assets', $this->ws))->assertOk()->assertSee(['Register aset', 'Printer']);

    $excursion = latpExcursion($this->ws);
    $asset = latpAsset($this->ws, 'Printer');
    foreach ([SimRole::FrontDesk, SimRole::Executive] as $role) {
        latpAs($this->ws, $role);
        foreach ([
            route('sim.logistics.temperature', $this->ws),
            route('sim.logistics.excursion', [$this->ws, $excursion->id]),
            route('sim.logistics.excursion.print', [$this->ws, $excursion->id]),
            route('sim.logistics.assets', $this->ws),
            route('sim.logistics.asset', [$this->ws, $asset->id]),
            route('sim.logistics.labels.assets', $this->ws),
            route('sim.logistics.depreciation.print', $this->ws),
        ] as $url) {
            $this->actingAs($this->student)->get($url)->assertForbidden();
        }
    }
});

it('pemantauan suhu: kartu titik, grafik 7 hari dengan bacaan di luar batas, ambil data sensor, catatan manual', function () {
    latpAs($this->ws, SimRole::PharmacyWarehouse);
    $point = inWorkspace($this->ws, fn () => SimTemperaturePoint::query()->where('code', 'LP-GF')->firstOrFail());

    $page = Livewire::actingAs($this->student)->test(TemperatureIndex::class, ['workspace' => $this->ws])
        ->assertSee(['Dalam batas', '2,0–8,0 °C', 'Grafik suhu', 'Ambil data sensor', 'Cetak kartu suhu'])
        ->set('range', '7h')
        ->assertSee(['Ringkasan per hari', 'Tertinggi 11,2 °C', '7 bacaan']);

    $this->travel(2)->hours();
    $before = inWorkspace($this->ws, fn () => SimTemperatureReading::query()->count());
    $page->call('fetchSensor');
    expect(inWorkspace($this->ws, fn () => SimTemperatureReading::query()->count()))->toBe($before + 8); // 2 titik × 4 bacaan

    // Catatan manual di luar batas (jam sekarang, sesudah bacaan sensor terakhir) membentuk penyimpangan baru
    // yang masih berlangsung.
    $page->call('openManual', $point->id)
        ->set('formAt', '2027-02-15T11:00')
        ->set('formTemperature', '9,6')
        ->set('formNote', 'Pintu lemari terbuka (simulasi)')
        ->call('recordManual')
        ->assertHasNoErrors()
        ->set('tab', 'penyimpangan')
        ->assertSee(['PSU-0001', 'PSU-0002', 'Masih berlangsung']);

    expect(latpExcursion($this->ws, 'PSU-0002')->isOngoing())->toBeTrue();

    $this->actingAs($this->student)->get(route('sim.logistics.temperature.card', [$this->ws, $point->id, 'bulan' => '2027-02']))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Kartu Suhu Penyimpanan', 'Februari 2027', 'PSU-0001', 'Pintu lemari terbuka (simulasi)']);
});

it('penyimpangan suhu: tindak lanjut per bets (tahan ke karantina) lalu verifikasi, dan laporan cetak', function () {
    latpAs($this->ws, SimRole::PharmacyWarehouse);
    $excursion = latpExcursion($this->ws);
    $batch = inWorkspace($this->ws, fn () => SimStockBatch::query()->where('batch_number', 'RGN-2704')->firstOrFail());

    $page = Livewire::actingAs($this->student)->test(TemperatureExcursionShow::class, ['workspace' => $this->ws, 'excursion' => $excursion->id])
        ->assertSee(['PSU-0001', 'RGN-2704', 'Catatan stabilitas (fiktif)', '3 jam 30 menit', 'Simpan tindak lanjut'])
        ->set('cause', 'Pintu lemari pendingin tidak tertutup rapat')
        ->set('action', 'Pintu ditutup, suhu dipantau tiap 30 menit')
        ->call('handle');
    expect($excursion->refresh()->status)->toBe(TemperatureExcursionStatus::Open); // keputusan bets belum dipilih

    $page->set("decisions.{$batch->id}.decision", 'hold')
        ->set("decisions.{$batch->id}.reason", 'Melebihi 2 jam di atas 8 °C')
        ->call('handle');
    $excursion->refresh();
    $hold = inWorkspace($this->ws, fn () => SimStockHold::query()->latest('id')->firstOrFail());
    expect($excursion->status)->toBe(TemperatureExcursionStatus::Handled)
        ->and($hold->reason)->toBe(StockHoldReason::Temperature)
        ->and($hold->quantity)->toBe(6);

    $this->actingAs($this->student)->get(route('sim.logistics.holds', $this->ws))->assertOk()->assertSee('Suhu menyimpang');

    latpAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(TemperatureExcursionShow::class, ['workspace' => $this->ws, 'excursion' => $excursion->id])
        ->assertSee(['Verifikasi', $hold->hold_number])
        ->assertDontSee('Simpan tindak lanjut')
        ->call('approve');
    expect($excursion->refresh()->status)->toBe(TemperatureExcursionStatus::Verified);

    $this->actingAs($this->student)->get(route('sim.logistics.excursion.print', [$this->ws, $excursion->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Laporan Penyimpangan Suhu', 'PSU-0001', '11,2 °C', 'RGN-2704', $hold->hold_number, 'Pintu lemari pendingin tidak tertutup rapat']);
});

it('aset dari penerimaan PO-0003: layar penerimaan tanpa bets, mutasi ke unit, berita acara, label', function () {
    latpAs($this->ws, SimRole::GeneralWarehouse);
    $order = inWorkspace($this->ws, fn () => SimPurchaseOrder::query()->where('po_number', 'PO-0003')->firstOrFail());

    Livewire::actingAs($this->student)->test(ReceiveOrder::class, ['workspace' => $this->ws, 'order' => $order->id])
        ->assertSee(['Barang aset', 'setiap unit lolos menjadi satu aset'])
        ->set('entries.0.delivered', '2')
        ->set('entries.0.accepted', '2')
        ->call('receive')
        ->assertSee(['AST-0010', 'AST-0011']);

    $asset = inWorkspace($this->ws, fn () => SimAsset::query()->where('asset_number', 'AST-0010')->firstOrFail());
    expect($asset->status)->toBe(AssetStatus::InStorage);

    Livewire::actingAs($this->student)->test(AssetShow::class, ['workspace' => $this->ws, 'asset' => $asset->id])
        ->assertSee(['Kursi roda', 'Masih di gudang', 'Rp1.500.000', 'Mutasi'])
        ->call('openMove')
        ->set('moveTo', (string) latpLocation($this->ws, 'IGD'))
        ->set('moveReason', 'Penempatan untuk ruang tunggu IGD')
        ->call('move')
        ->assertSee(['MTA-0001', 'Dipakai di IGD']);

    expect($asset->refresh()->status)->toBe(AssetStatus::InUse);
    $movement = $asset->movements()->firstOrFail();

    $this->actingAs($this->student)->get(route('sim.logistics.asset.movement.print', [$this->ws, $movement->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Berita Acara Serah Terima Aset', 'MTA-0001', 'AST-0010', 'Penempatan untuk ruang tunggu IGD']);
    $this->actingAs($this->student)->get(route('sim.logistics.receipt.print', [$this->ws, $order->receipts()->firstOrFail()->id]))
        ->assertOk()->assertSee('AST-0010, AST-0011');
    $this->actingAs($this->student)->get(route('sim.logistics.labels.assets', [$this->ws, 'aset' => $asset->id]))
        ->assertOk()->assertSee(['Label Aset', 'SIMULASI', 'Kode batang AST-0010'])->assertDontSee('AST-0001');

    Livewire::actingAs($this->student)->test(AssetIndex::class, ['workspace' => $this->ws, 'tab' => 'mutasi'])->assertSee(['MTA-0001', 'Gudang Umum']);
});

it('aset rusak berat: ajukan penghapusan, Pemberi Persetujuan menyetujui, berita acara penghapusan', function () {
    latpAs($this->ws, SimRole::GeneralWarehouse);
    $printer = latpAsset($this->ws, 'Printer');

    Livewire::actingAs($this->student)->test(AssetShow::class, ['workspace' => $this->ws, 'asset' => $printer->id])
        ->assertSee(['Rusak berat', 'papan sirkuit rusak'])
        ->call('openDisposal')
        ->assertSet('disposalReason', AssetDisposalReason::MajorDamage->value)
        ->set('disposalExplanation', 'Papan sirkuit rusak menurut teknisi, tidak ekonomis diperbaiki')
        ->call('requestDisposal')
        ->assertSee('menunggu keputusan Pemberi Persetujuan');

    $disposal = inWorkspace($this->ws, fn () => SimAssetDisposal::query()->firstOrFail());
    expect($disposal->disposal_number)->toBe('PHA-0001');

    latpAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(AssetIndex::class, ['workspace' => $this->ws, 'tab' => 'penghapusan'])->assertSee(['PHA-0001', 'Putuskan']);
    Livewire::actingAs($this->student)->test(AssetShow::class, ['workspace' => $this->ws, 'asset' => $printer->id])
        ->assertSee('Putuskan penghapusan')
        ->call('approve');

    expect($disposal->refresh()->status)->toBe(AssetDisposalStatus::Approved)
        ->and($printer->refresh()->status)->toBe(AssetStatus::Disposed);

    $this->actingAs($this->student)->get(route('sim.logistics.asset.disposal.print', [$this->ws, $disposal->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Berita Acara Penghapusan Aset', 'PHA-0001', 'Printer', 'Rusak berat']);
});

it('penyusutan: pratinjau bulan lalu, Bagian Keuangan menetapkan, cetak & ekspor sama, tarik ke lembar biaya', function () {
    latpAs($this->ws, SimRole::GeneralWarehouse);
    Livewire::actingAs($this->student)->test(AssetIndex::class, ['workspace' => $this->ws, 'tab' => 'penyusutan'])
        ->assertSee(['Januari 2027', 'Rp523.750', 'Belum ditetapkan', 'Bagian Keuangan yang menetapkan'])
        ->assertDontSee('Tetapkan penyusutan');

    latpAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(AssetIndex::class, ['workspace' => $this->ws, 'tab' => 'penyusutan'])
        ->assertSee('Tetapkan penyusutan')
        ->call('post')
        ->assertSee(['PSY-2027-01', 'Ditetapkan']);

    $run = inWorkspace($this->ws, fn () => SimDepreciationRun::query()->firstOrFail());
    expect((float) $run->total)->toBe(523750.0)->and($run->asset_count)->toBe(9);

    $this->actingAs($this->student)->get(route('sim.logistics.depreciation.print', [$this->ws, 'bulan' => '2027-01']))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Daftar Penyusutan Aset', 'Ditetapkan PSY-2027-01', 'Rp523.750', 'Tensimeter digital', 'Rp20.000']);
    $csv = $this->actingAs($this->student)->get(route('sim.logistics.depreciation.export', [$this->ws, 'csv', 'bulan' => '2027-01']))->assertOk()->streamedContent();
    expect($csv)->toContain('DATA SIMULASI')->toContain('523750')->toContain('PSY-2027-01');
    $this->actingAs($this->student)->get(route('sim.logistics.depreciation.export', [$this->ws, 'xlsx', 'bulan' => '2027-01']))->assertOk();

    // Aliran U-05C → U-05B: baris penyusutan di lembar biaya pusat biaya PB-09 Januari 2027.
    $center = inWorkspace($this->ws, fn () => SimCostCenter::query()->where('code', 'PB-09')->firstOrFail());
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->assertSee('Tarik penyusutan (U-05C)')
        ->set('costCenter', (string) $center->id)
        ->set('period', '2027-01')
        ->call('addDepreciation')
        ->assertSee(['Penyusutan aset (U-05C)', 'PSY-2027-01', 'Rp237.500'])
        ->call('addDepreciation')
        ->assertCount('lines', 2); // satu baris kosong bawaan + satu baris penyusutan (tidak dobel)
});

it('dasbor persediaan menampilkan ringkasan pengembangan, juga untuk Pimpinan tanpa tautan', function () {
    latpAs($this->ws, SimRole::Executive);
    Livewire::actingAs($this->student)->test(InventoryDashboard::class, ['workspace' => $this->ws])
        ->assertSee(['Mencapai titik pesan ulang', 'Penyimpangan suhu belum selesai', 'Aset aktif', 'Nilai buku aset'])
        ->assertDontSeeHtml('logistik/aset');

    latpAs($this->ws, SimRole::PharmacyWarehouse);
    Livewire::actingAs($this->student)->test(InventoryDashboard::class, ['workspace' => $this->ws])
        ->assertSeeHtml(route('sim.logistics.temperature', [$this->ws, 'tab' => 'penyimpangan']));
});

it('isian barang: kondisi simpan + catatan stabilitas, dan barang aset hanya untuk kategori Umum', function () {
    latpAs($this->ws, SimRole::GeneralWarehouse);
    Livewire::actingAs($this->student)->test(ItemIndex::class, ['workspace' => $this->ws])
        ->call('openItem')
        ->set('itemCode', 'UMM-009')
        ->set('itemName', 'Lemari obat')
        ->set('itemCategory', 'general')
        ->set('itemBaseUnit', 'unit')
        ->set('itemIsAsset', true)
        ->assertSee(['Kelompok aset', 'Umur manfaat (bulan)'])
        ->set('itemAssetGroup', 'furniture')
        ->set('itemUsefulLife', '96')
        ->call('saveItem')
        ->assertHasNoErrors();

    $item = inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'UMM-009')->firstOrFail());
    expect($item->is_asset)->toBeTrue()->and($item->useful_life_months)->toBe(96)->and($item->has_expiry)->toBeFalse();

    latpAs($this->ws, SimRole::PharmacyWarehouse);
    Livewire::actingAs($this->student)->test(ItemIndex::class, ['workspace' => $this->ws])
        ->assertSee(['Dingin 2–8 °C', 'Barang aset'])
        ->call('openItem')
        ->assertDontSee('Umur manfaat (bulan)')
        ->set('itemCode', 'BHP-020')
        ->set('itemName', 'Vaksin latihan')
        ->set('itemCategory', 'bmhp')
        ->set('itemBaseUnit', 'vial')
        ->set('itemStorage', 'cold')
        ->set('itemStabilityNote', 'Tidak boleh beku (fiktif)')
        ->call('saveItem')
        ->assertHasNoErrors();

    $vaccine = inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'BHP-020')->firstOrFail());
    expect($vaccine->storage_condition)->toBe(StorageCondition::Cold)->and($vaccine->stability_note)->toBe('Tidak boleh beku (fiktif)');
});

it('pindai nomor aset menampilkan data aset', function () {
    latpAs($this->ws, SimRole::RequestingUnit);
    Livewire::actingAs($this->student)->test(ScanIndex::class, ['workspace' => $this->ws])
        ->assertSee('AST-0001')
        ->call('scanSample', 'ast-0001')
        ->assertSee(['Label aset', 'Tensimeter digital', 'Nilai buku', 'Buka data aset']);
});

it('kunci jawaban U-05C pengembangan dan kartu hasil kerja mengikuti hasil kerja kelompok', function () {
    $keys = ['u05c.reorder_plan', 'u05c.supplier_evaluation', 'trap.temperature_excursion', 'u05c.asset_receipt', 'trap.damaged_asset', 'u05c.depreciation_posted'];
    $rows = fn () => collect((new AnswerKey($this->ws->refresh()))->checks())->whereIn('key', $keys)->keyBy('key');

    expect(array_diff($keys, AnswerKeyCatalog::keys()))->toBe([])
        ->and($rows()->keys()->all())->toBe($keys)
        ->and($rows()->pluck('status')->unique()->values()->all())->toBe(['pending'])
        ->and($rows()['u05c.depreciation_posted']['expected'])->toContain('Rp523.750');

    $this->actingAs($this->student);
    $ws = $this->ws;
    $in = fn (SimRole $role, Closure $do) => asSimRole($ws, $role, $do);

    // Pemesanan ulang & evaluasi pemasok
    $plan = $in(SimRole::Procurement, fn () => app(PrepareReorderPlan::class)->handle());
    $in(SimRole::Procurement, fn () => app(ReviseProcurementPlan::class)->submit($plan));
    $in(SimRole::Approver, fn () => app(DecideProcurementPlan::class)->approve($plan->refresh()));
    $evaluation = $in(SimRole::Procurement, fn () => app(PrepareSupplierEvaluation::class)->handle(SimSupplier::query()->where('code', 'SUP-02')->firstOrFail(), CarbonImmutable::parse('2026-11-17'), CarbonImmutable::parse('2027-02-15')));
    $evaluation = $in(SimRole::Procurement, fn () => app(ReviseSupplierEvaluation::class)->update($evaluation, 'continue', null, null));
    $evaluation = $in(SimRole::Procurement, fn () => app(ReviseSupplierEvaluation::class)->submit($evaluation));
    $in(SimRole::Approver, fn () => app(DecideSupplierEvaluation::class)->approve($evaluation));

    // Suhu
    $excursion = latpExcursion($ws);
    $batchId = inWorkspace($ws, fn () => SimStockBatch::query()->where('batch_number', 'RGN-2704')->value('id'));
    $in(SimRole::PharmacyWarehouse, fn () => app(HandleTemperatureExcursion::class)->handle($excursion, 'Pintu tidak tertutup rapat', 'Pintu ditutup dan dipantau', [$batchId => ['decision' => 'hold', 'reason' => null]]));
    $in(SimRole::Approver, fn () => app(VerifyTemperatureExcursion::class)->approve($excursion->refresh()));

    // Aset: terima PO-0003 lalu tempatkan kedua kursi roda; hapus printer
    $order = inWorkspace($ws, fn () => SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0003')->firstOrFail());
    $in(SimRole::GeneralWarehouse, fn () => app(ReceiveGoods::class)->handle($order, [['line_id' => $order->lines->first()->id, 'delivered' => 2, 'accepted' => 2]]));
    $igd = inWorkspace($ws, fn () => SimStockLocation::query()->where('code', 'IGD')->firstOrFail());
    foreach (inWorkspace($ws, fn () => SimAsset::query()->whereNotNull('sim_goods_receipt_line_id')->get()) as $chair) {
        $in(SimRole::GeneralWarehouse, fn () => app(MoveAsset::class)->handle($chair, $igd, 'Penempatan ruang tunggu IGD'));
    }
    $disposal = $in(SimRole::GeneralWarehouse, fn () => app(RequestAssetDisposal::class)->handle(latpAsset($ws, 'Printer'), AssetDisposalReason::MajorDamage, 'Papan sirkuit rusak, tidak bisa diperbaiki'));
    $in(SimRole::Approver, fn () => app(DecideAssetDisposal::class)->approve($disposal));

    // Penyusutan bulan lalu
    $in(SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));

    $after = $rows();
    expect($after->pluck('status', 'key')->all())->toBe(array_fill_keys($keys, 'match'))
        ->and($after['u05c.reorder_plan']['actual'])->toContain('RPU-0001')->toContain('79')
        ->and($after['u05c.supplier_evaluation']['actual'])->toContain('90,76')
        ->and($after['trap.temperature_excursion']['actual'])->toContain('Suhu menyimpang')
        ->and($after['u05c.asset_receipt']['actual'])->toContain('2 ditempatkan')
        ->and($after['trap.damaged_asset']['actual'])->toContain('PHA-0001')
        ->and($after['u05c.depreciation_posted']['actual'])->toContain('PSY-2027-01');

    $outputs = collect((new WorkSummary($ws))->outputs())->pluck('value', 'label');
    expect($outputs['Usulan pemesanan ulang disetujui (U-05C)'])->toBe(1)
        ->and($outputs['Evaluasi pemasok disetujui (U-05C)'])->toBe(1)
        ->and($outputs['Penyimpangan suhu diverifikasi (U-05C)'])->toBe(1)
        ->and($outputs['Aset ditempatkan (U-05C)'])->toBe(2)
        ->and($outputs['Penyusutan ditetapkan (U-05C)'])->toBe(1);
});

it('dosen membaca halaman suhu dan aset tanpa tombol ubah', function () {
    $excursion = latpExcursion($this->ws);
    $printer = latpAsset($this->ws, 'Printer');

    Livewire::actingAs($this->lecturer)->test(TemperatureIndex::class, ['workspace' => $this->ws])
        ->assertSee('Lemari pendingin Gudang Farmasi')
        ->assertDontSee('Ambil data sensor');
    Livewire::actingAs($this->lecturer)->test(TemperatureExcursionShow::class, ['workspace' => $this->ws, 'excursion' => $excursion->id])
        ->assertSee('RGN-2704')
        ->assertDontSee('Simpan tindak lanjut');
    Livewire::actingAs($this->lecturer)->test(AssetShow::class, ['workspace' => $this->ws, 'asset' => $printer->id])
        ->assertSee('Printer')
        ->assertDontSeeHtml('openMove')
        ->assertDontSeeHtml('openDisposal');
    Livewire::actingAs($this->lecturer)->test(AssetIndex::class, ['workspace' => $this->ws, 'tab' => 'penyusutan'])
        ->assertSee('Rp523.750')
        ->assertDontSee('Tetapkan penyusutan');
});
