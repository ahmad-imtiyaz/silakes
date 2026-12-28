<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Enums\BillAdjustmentStatus;
use App\Enums\CostSheetStatus;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Billing\BillShow;
use App\Livewire\Simulation\Finance\CostSheetIndex;
use App\Livewire\Simulation\Finance\CostSheetShow;
use App\Livewire\Simulation\Finance\ReconciliationIndex;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimReconciliation;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/**
 * Halaman lanjutan U-05B (langkah 16-5): rincian tagihan per jenis layanan + koreksi rincian (KTG-),
 * piutang, Biaya Layanan & Unit (LBY-), Rekonsiliasi & Laporan (REK-), cetak/ekspor, kunci jawaban.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FinanceOfficer]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::Cashier, SimRole::Approver, SimRole::Procurement, SimRole::FrontDesk] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function fapAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function fapDuplicateBill(SimWorkspace $ws): SimBill
{
    return inWorkspace($ws, fn () => SimBill::query()->whereHas('visit.patient', fn ($q) => $q->where('rm_number', 'SIM-000014'))->sole());
}

/** @return array<string, array{expected: string, actual: string, status: string}> */
function fapAnswerRows(SimWorkspace $ws): array
{
    return collect((new AnswerKey($ws->refresh()))->checks())
        ->where('unit', 'U-05B')
        ->keyBy('title')
        ->map(fn (array $row) => ['expected' => $row['expected'], 'actual' => $row['actual'], 'status' => $row['status']])
        ->all();
}

it('menu Biaya Layanan & Unit serta Rekonsiliasi & Laporan mengikuti urutan dokumen dan peran', function () {
    fapAs($this->ws, SimRole::FinanceOfficer);
    $this->actingAs($this->student)->get(route('sim.finance.costs', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Akun, Pusat Biaya &amp; Tarif', 'Rencana Anggaran', 'Tagihan &amp; Kasir', 'Belanja &amp; Utang Pemasok', 'Biaya Layanan &amp; Unit', 'Rekonsiliasi &amp; Laporan'], false);

    // Kasir: rekonsiliasi, kas, piutang ya; realisasi anggaran & biaya per layanan tidak.
    fapAs($this->ws, SimRole::Cashier);
    $this->actingAs($this->student)->get(route('sim.finance.reconciliation', $this->ws))
        ->assertOk()->assertSee(['Rekonsiliasi', 'Piutang', 'Saldo per kunjungan'])->assertDontSee(['Realisasi anggaran', 'Biaya per layanan']);
    $this->actingAs($this->student)->get(route('sim.finance.costs', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.finance.reports.print', [$this->ws, 'realisasi']))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.finance.reports.export', [$this->ws, 'biaya', 'csv']))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.finance.reports.print', [$this->ws, 'kas']))->assertOk();

    // Petugas loket tidak membuka keduanya; Pengadaan hanya melihat lembar biaya.
    fapAs($this->ws, SimRole::FrontDesk);
    foreach (['sim.finance.costs', 'sim.finance.reconciliation', 'sim.billing.receivables.print'] as $route) {
        $this->actingAs($this->student)->get(route($route, $this->ws))->assertForbidden();
    }
    fapAs($this->ws, SimRole::Procurement);
    $this->actingAs($this->student)->get(route('sim.finance.costs', $this->ws))->assertOk()->assertDontSee('Susun dari kasus latihan');
    $this->actingAs($this->student)->get(route('sim.finance.cost.create', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.finance.reconciliation', $this->ws))->assertForbidden();

    // Dosen pengampu membaca semuanya.
    $this->actingAs($this->lecturer)->get(route('sim.finance.reconciliation', [$this->ws, 'tab' => 'biaya']))->assertOk()->assertSee('Biaya per layanan');
});

it('tagihan dirinci per jenis layanan; koreksi rincian diajukan kasir lalu disetujui pemberi persetujuan', function () {
    $bill = asSimRole($this->ws, SimRole::Cashier, function () {
        $visit = simPatient('SIM-000002')->visits()->sole();

        return app(FinalizeBill::class)->handle(app(GenerateBill::class)->handle($visit))->refresh();
    });
    $total = (float) $bill->total_amount;

    fapAs($this->ws, SimRole::Cashier);
    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->assertSee(['Pendaftaran', 'Subtotal', 'Koreksi rincian tagihan', 'Ajukan koreksi'])
        ->call('openAdjustment')
        ->set('adjustDirection', 'minus')
        ->set('adjustAmount', '10000')
        ->set('adjustDescription', 'Biaya pendaftaran tertagih dua kali')
        ->set('adjustReason', 'Catatan loket hanya satu pendaftaran')
        ->call('requestAdjustment')
        ->assertHasNoErrors()
        ->assertSee(['KTG-0001', 'Diajukan'])
        ->assertDontSee('openApproveAdjustment');

    $adjustment = inWorkspace($this->ws, fn () => SimBillAdjustment::query()->sole());
    expect((float) $adjustment->amount)->toBe(-10000.0)
        ->and((float) $bill->refresh()->total_amount)->toBe($total);

    // Daftar koreksi di Tagihan & Kasir; pemberi persetujuan melihat pemberitahuan lalu menyetujui.
    fapAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])
        ->assertSee('1 koreksi rincian tagihan menunggu keputusan Anda.')
        ->set('tab', 'koreksi')
        ->assertSee(['KTG-0001', 'Biaya pendaftaran tertagih dua kali']);

    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->assertDontSee('Ajukan koreksi')
        ->call('openApproveAdjustment', $adjustment->id)
        ->set('decisionNote', 'Sesuai catatan loket')
        ->call('approveAdjustment')
        ->assertHasNoErrors()
        ->assertSee(['Jumlah rincian', 'Koreksi rincian disetujui', rupiah($total - 10000)]);

    expect($adjustment->refresh()->status)->toBe(BillAdjustmentStatus::Approved)
        ->and((float) $bill->refresh()->total_amount)->toBe($total - 10000);
});

it('tagihan SIM-000014 menampilkan kelebihan bayar; tab piutang dan cetaknya memakai angka yang sama', function () {
    $bill = fapDuplicateBill($this->ws);

    fapAs($this->ws, SimRole::Cashier);
    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->assertSee(['Kelebihan bayar', rupiah(100000), 'Pemberi Persetujuan']);

    $page = Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'piutang')
        ->assertSee(['Umur piutang', '0–30 hari', 'Cetak daftar piutang']);

    $print = $this->actingAs($this->student)->get(route('sim.billing.receivables.print', $this->ws))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Umur piutang']);

    // Total umur piutang di layar = di cetak.
    $footer = $page->viewData('receivables')->sections[0]->footer;
    $footerTotal = rupiah((float) $footer[array_key_last($footer)]);
    $print->assertSee($footerTotal);
});

it('lembar biaya disusun dari kasus latihan: biaya per layanan Rp100.000 vs tarif Rp90.000, lalu final dan dicetak', function () {
    fapAs($this->ws, SimRole::FinanceOfficer);
    $this->actingAs($this->student)->get(route('sim.finance.costs', $this->ws))
        ->assertOk()->assertSee(['Kasus latihan dari paket data', 'Pemeriksaan darah lengkap', 'Susun dari kasus latihan']);

    $page = Livewire::withQueryParams(['kasus' => '1'])->actingAs($this->student)
        ->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->assertSet('period', '2027-01')
        ->assertSet('volume', '100')
        ->assertSee([rupiah(8000000), rupiah(2000000), rupiah(100000), rupiah(90000), rupiah(-10000)]);

    // Laboratorium tidak punya lokasi stok: tombol tarik pemakaian tidak menambah baris kosong.
    $page->call('addUsage');
    expect(collect($page->get('lines'))->where('source', 'stock_usage'))->toBeEmpty();

    // IGD memakai barang (kartu stok U-05C): baris pemakaian ditambahkan sekali saja.
    $case = $page->get('costCenter');
    $igd = inWorkspace($this->ws, fn () => SimCostCenter::query()->where('code', 'PB-04')->value('id'));
    $page->set('costCenter', (string) $igd)->call('addUsage')->assertSee(['Pemakaian barang (U-05C)', 'Dihitung ulang dari kartu stok'])
        ->call('addUsage');
    expect(collect($page->get('lines'))->where('source', 'stock_usage'))->toHaveCount(1);
    $page->call('removeLine', count($page->get('lines')) - 1)->set('costCenter', $case);

    $page->call('finalize')->assertHasNoErrors()->assertRedirect();

    $sheet = inWorkspace($this->ws, fn () => SimCostSheet::query()->sole());
    expect($sheet->status)->toBe(CostSheetStatus::Final)
        ->and($sheet->sheet_number)->toBe('LBY-0001')
        ->and((float) $sheet->tariff_amount)->toBe(90000.0);

    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws, 'sheet' => $sheet->id])
        ->assertSee(['Lembar Biaya LBY-0001', 'Final', rupiah(100000), 'Tarif umum (dibekukan)'])
        ->assertDontSee('Simpan draf');

    Livewire::actingAs($this->student)->test(CostSheetIndex::class, ['workspace' => $this->ws])
        ->assertSee(['LBY-0001', rupiah(100000), rupiah(-10000)]);

    $this->actingAs($this->student)->get(route('sim.finance.cost.print', [$this->ws, $sheet->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Lembar Biaya Layanan', 'LBY-0001', rupiah(100000), rupiah(-10000)]);

    // Laporan "Biaya per layanan" berisi lembar final yang sama.
    $this->actingAs($this->student)->get(route('sim.finance.reports.print', [$this->ws, 'biaya', 'mulai' => '2027-01-01', 'sampai' => '2027-02-15']))
        ->assertOk()->assertSee(['LBY-0001', rupiah(100000)]);

    $outputs = collect((new WorkSummary($this->ws->refresh()))->outputs())->pluck('value', 'label');
    expect($outputs['Lembar biaya final (U-05B)'])->toBe(1);
});

it('lembar biaya baru menolak isian kosong dan Pengadaan hanya melihat lembar final', function () {
    fapAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->call('save')
        ->assertHasErrors(['costCenter', 'serviceType']);

    $page = Livewire::withQueryParams(['kasus' => '1'])->actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws]);
    $page->call('save')->assertHasNoErrors();
    $sheet = inWorkspace($this->ws, fn () => SimCostSheet::query()->sole());
    expect($sheet->status)->toBe(CostSheetStatus::Draft);

    fapAs($this->ws, SimRole::Procurement);
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws, 'sheet' => $sheet->id])
        ->assertSee(['Draf', rupiah(100000)])
        ->assertDontSee(['Simpan draf', 'Finalisasi', 'Tarik pemakaian barang']);

    // Bagian Keuangan menghapus draf.
    fapAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws, 'sheet' => $sheet->id])
        ->call('delete')->assertRedirect(route('sim.finance.costs', $this->ws));
    expect(inWorkspace($this->ws, fn () => SimCostSheet::query()->count()))->toBe(0);
});

it('rekonsiliasi menemukan pembayaran ganda SIM-000014; berita REK- final, cetak dan ekspor sama dengan layar', function () {
    $bill = fapDuplicateBill($this->ws);

    fapAs($this->ws, SimRole::FinanceOfficer);
    $page = Livewire::actingAs($this->student)->test(ReconciliationIndex::class, ['workspace' => $this->ws])
        ->assertSet('start', '2027-02-01')
        ->assertSet('end', '2027-02-15')
        ->assertSee(['Pembayaran ganda', 'Kelebihan bayar', $bill->bill_number, 'Saldo per kunjungan', 'Finalisasi berita rekonsiliasi']);

    $result = $page->viewData('result');
    expect($result->counts()['R-1'])->toBe(1)
        ->and($result->counts()['R-4'])->toBe(1);

    // Ada temuan: catatan tindak lanjut wajib.
    $page->call('openFinalize')->set('notes', '')->call('finalize');
    expect(inWorkspace($this->ws, fn () => SimReconciliation::query()->count()))->toBe(0);

    $page->set('notes', 'Pembayaran ganda SIM-000014 diajukan koreksi ke Pemberi Persetujuan')
        ->call('finalize')
        ->assertHasNoErrors()
        ->assertSee(['REK-0001', 'Tindak lanjut: Pembayaran ganda SIM-000014']);

    $reconciliation = inWorkspace($this->ws, fn () => SimReconciliation::query()->sole());
    $this->actingAs($this->student)->get(route('sim.finance.reconciliation.print', [$this->ws, $reconciliation->id]))
        ->assertOk()
        ->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'REK-0001', 'Pembayaran ganda', $bill->bill_number, 'Disusun oleh']);

    // Ekspor rekonsiliasi: total tagihan & yang dibayar sama dengan kartu di layar.
    $csv = $this->actingAs($this->student)->get(route('sim.finance.reports.export', [$this->ws, 'rekonsiliasi', 'csv', 'mulai' => '2027-02-01', 'sampai' => '2027-02-15']));
    $csv->assertOk();
    $content = $csv->streamedContent();
    expect($content)->toContain('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->toContain($bill->bill_number)
        ->toContain(rupiah($result->summary['billed']))
        ->toContain(rupiah($result->summary['paid']));

    $this->actingAs($this->student)->get(route('sim.finance.reports.export', [$this->ws, 'rekonsiliasi', 'xlsx']))->assertOk()->assertDownload();

    // Setelah satu kuitansi dikoreksi, temuan hilang dan kunci jawaban jadi sesuai.
    $second = inWorkspace($this->ws, fn () => $bill->payments()->orderByDesc('id')->first());
    asSimRole($this->ws, SimRole::Approver, fn () => app(CorrectPayment::class)->handle($second, 'Kuitansi kedua tercatat dua kali'));

    $after = Livewire::actingAs($this->student)->test(ReconciliationIndex::class, ['workspace' => $this->ws])->viewData('result');
    expect($after->counts()['R-1'])->toBe(0)->and($after->counts()['R-4'])->toBe(0);

    $rows = fapAnswerRows($this->ws);
    expect($rows['Jebakan: pembayaran ganda tagihan SIM-000014']['status'])->toBe('match');
});

it('tab laporan kas, realisasi, dan piutang tampil; periode tidak sah kembali ke bulan berjalan', function () {
    fapAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(ReconciliationIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'kas')->assertSee(['Tunai', 'Kas bersih'])
        ->set('tab', 'realisasi')->assertSee(['Pagu', 'Sisa'])
        ->set('tab', 'piutang')->assertSee('Umur piutang')
        ->set('end', '2027-03-01')->assertSee('Ditampilkan bulan berjalan')
        ->call('lastMonth')->assertSet('start', '2027-01-01')->assertSet('end', '2027-01-31');

    $this->actingAs($this->student)->get(route('sim.finance.reports.print', [$this->ws, 'realisasi']))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Ringkasan realisasi anggaran 2027']);
});

it('kunci jawaban U-05B: jebakan harga tagihan pemasok, tagihan dibayar, lembar biaya, pembayaran ganda', function () {
    $rows = fapAnswerRows($this->ws);

    expect($rows)->toHaveKeys([
        'Jebakan: harga tagihan pemasok ANF/INV/0417 tidak cocok',
        'Tagihan pemasok TATS-0092 dibayar',
        'Lembar biaya Pemeriksaan darah lengkap',
        'Jebakan: pembayaran ganda tagihan SIM-000014',
    ])
        ->and($rows['Jebakan: harga tagihan pemasok ANF/INV/0417 tidak cocok']['status'])->toBe('pending')
        ->and($rows['Lembar biaya Pemeriksaan darah lengkap']['expected'])->toContain(rupiah(100000))
        ->and($rows['Jebakan: pembayaran ganda tagihan SIM-000014']['status'])->toBe('pending')
        ->and($rows['Jebakan: pembayaran ganda tagihan SIM-000014']['actual'])->toContain('kelebihan');

    // Tidak ada lagi baris "Periksa manual" untuk jebakan U-05B.
    expect(collect($rows)->where('status', 'manual'))->toBeEmpty();

    fapAs($this->ws, SimRole::FinanceOfficer);
    Livewire::withQueryParams(['kasus' => '1'])->actingAs($this->student)
        ->test(CostSheetShow::class, ['workspace' => $this->ws])->call('finalize');

    expect(fapAnswerRows($this->ws)['Lembar biaya Pemeriksaan darah lengkap']['status'])->toBe('match');
});
