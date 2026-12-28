<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Enums\BudgetStatus;
use App\Enums\SimRole;
use App\Enums\SupplierInvoiceStatus;
use App\Livewire\Simulation\Finance\BudgetIndex;
use App\Livewire\Simulation\Finance\BudgetShow;
use App\Livewire\Simulation\Finance\FinanceSetupIndex;
use App\Livewire\Simulation\Finance\SupplierInvoiceIndex;
use App\Livewire\Simulation\Finance\SupplierInvoiceShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierPayment;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/**
 * Halaman inti U-05B lanjutan (langkah 16-3): Akun, Pusat Biaya & Tarif; Rencana Anggaran;
 * Belanja & Utang Pemasok; dan dokumen cetaknya.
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

    foreach ([SimRole::RequestingUnit, SimRole::Procurement, SimRole::Approver, SimRole::GeneralWarehouse, SimRole::Cashier, SimRole::FrontDesk] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function finUiAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

it('menu keuangan mengikuti urutan dokumen; peran di luar keuangan lanjutan ditolak', function () {
    finUiAs($this->ws, SimRole::Approver);
    $this->actingAs($this->student)->get(route('sim.finance.budgets', $this->ws))
        ->assertOk()
        ->assertSeeInOrder(['Akun, Pusat Biaya &amp; Tarif', 'Rencana Anggaran', 'Tagihan &amp; Kasir', 'Rekap Kas', 'Belanja &amp; Utang Pemasok'], false);

    foreach ([SimRole::FrontDesk, SimRole::Cashier] as $role) {
        finUiAs($this->ws, $role);
        foreach (['sim.finance.setup', 'sim.finance.budgets', 'sim.finance.invoices', 'sim.finance.budgets.print', 'sim.finance.invoices.print'] as $route) {
            $this->actingAs($this->student)->get(route($route, $this->ws))->assertForbidden();
        }
    }

    // Unit Pemakai boleh membuka; Pengadaan tidak bisa menyusun usulan baru.
    finUiAs($this->ws, SimRole::RequestingUnit);
    $this->actingAs($this->student)->get(route('sim.finance.budget.create', $this->ws))->assertOk()->assertSee('Susun Usulan Anggaran');
    finUiAs($this->ws, SimRole::Procurement);
    $this->actingAs($this->student)->get(route('sim.finance.budget.create', $this->ws))->assertForbidden();
    $this->actingAs($this->student)->get(route('sim.finance.invoices', $this->ws))->assertOk()->assertDontSee('Catat tagihan lain');
});

it('akun, pusat biaya, dan pemasangan: Bagian Keuangan mengubah, peran lain hanya melihat', function () {
    finUiAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->assertSee(['5.1.02', 'Belanja BMHP', 'Tambah akun'])
        ->call('openAccount')
        ->set('accountCode', '5.2.04')
        ->set('accountName', 'Beban sewa alat (uji)')
        ->set('accountType', 'expense')
        ->call('saveAccount')
        ->assertHasNoErrors()
        ->assertSee('Beban sewa alat (uji)')
        ->set('tab', 'pusat-biaya')
        ->assertSee(['PB-07', 'Instalasi Farmasi', 'Laboratorium'])
        ->set('tab', 'pemasangan')
        ->assertSee(['Jenis layanan → akun pendapatan', 'Kasa steril', 'Area Karantina', 'Tidak dipasang (tempat menahan stok)']);

    $account = inWorkspace($this->ws, fn () => SimAccount::query()->where('code', '5.2.04')->firstOrFail());
    $item = inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'UMM-003')->firstOrFail());

    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->call('linkItemAccount', $item->id, (string) $account->id);

    expect($item->refresh()->sim_account_id)->toBe($account->id);

    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'tarif')
        ->assertSee(['Pemeriksaan darah lengkap', 'Rp90.000', 'Kelola tarif']);

    finUiAs($this->ws, SimRole::Procurement);
    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->assertSee('Mode lihat')
        ->assertDontSee('Tambah akun')
        ->call('linkItemAccount', $item->id, '');

    expect($item->refresh()->sim_account_id)->toBe($account->id);
});

it('usulan anggaran lewat layar: susun → ajukan → setujui, ringkasan dan cetak', function () {
    finUiAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(BudgetIndex::class, ['workspace' => $this->ws])
        ->assertSee(['Pagu 2027', 'Rp37.200.000', 'Rp1.480.000', 'PO-0001', 'PO-0002', 'ANG-0001', 'Instalasi Farmasi']);

    $center = inWorkspace($this->ws, fn () => SimCostCenter::query()->where('code', 'PB-05')->value('id'));
    $account = inWorkspace($this->ws, fn () => SimAccount::query()->where('code', '5.1.02')->value('id'));

    finUiAs($this->ws, SimRole::RequestingUnit);
    $page = Livewire::actingAs($this->student)->test(BudgetShow::class, ['workspace' => $this->ws])
        ->set('costCenter', (string) $center)
        ->set('lines.0.sim_account_id', (string) $account)
        ->set('lines.0.description', 'Reagen dan BMHP laboratorium')
        ->set('lines.0.volume', '12')
        ->set('lines.0.unit_price', '400000')
        ->assertSee('Rp4.800.000')
        ->call('submit');

    $budget = inWorkspace($this->ws, fn () => SimBudget::query()->where('budget_number', 'ANG-0003')->firstOrFail());
    $page->assertRedirect(route('sim.finance.budget', [$this->ws, $budget->id]));
    expect($budget->status)->toBe(BudgetStatus::Submitted)
        ->and($budget->proposer_sim_role)->toBe('requesting_unit');

    finUiAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(BudgetShow::class, ['workspace' => $this->ws, 'budget' => $budget->id])
        ->assertSee(['ANG-0003', 'Reagen dan BMHP laboratorium', 'Setujui'])
        ->assertDontSee('Simpan draf')
        ->call('openApprove')
        ->call('approve');

    expect($budget->refresh()->status)->toBe(BudgetStatus::Approved);

    Livewire::actingAs($this->student)->test(BudgetIndex::class, ['workspace' => $this->ws])
        ->assertSee(['Rp42.000.000', 'Laboratorium'])
        ->set('tab', 'usulan')
        ->assertSee(['ANG-0003', 'Unit Pemakai']);

    $this->actingAs($this->student)->get(route('sim.finance.budget.print', [$this->ws, $budget->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Usulan Anggaran', 'ANG-0003', 'Reagen dan BMHP laboratorium', 'Rp4.800.000']);
    $this->actingAs($this->student)->get(route('sim.finance.budgets.print', [$this->ws, 'tahun' => 2027]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Ringkasan Realisasi Anggaran', 'Rp42.000.000', 'PO-0001']);
});

it('tagihan pemasok lewat layar: jebakan harga dikembalikan, tagihan cocok dibayar dengan BKK', function () {
    finUiAs($this->ws, SimRole::FinanceOfficer);

    // Tagihan tiruan CV Alkes: dicatat persis, ternyata harga kasa tidak cocok → dikembalikan.
    Livewire::actingAs($this->student)->test(SupplierInvoiceIndex::class, ['workspace' => $this->ws])
        ->assertSee(['ANF/INV/0417', 'TATS-0092', 'Belum dicatat', 'Rp980.000'])
        ->call('openIncoming', 0)
        ->assertSet('invoiceNumber', 'ANF/INV/0417')
        ->assertSet('dueDate', '2027-03-16')
        ->call('recordInvoice')
        ->assertHasNoErrors();

    $trap = inWorkspace($this->ws, fn () => SimSupplierInvoice::query()->where('supplier_invoice_number', 'ANF/INV/0417')->firstOrFail());

    Livewire::actingAs($this->student)->test(SupplierInvoiceShow::class, ['workspace' => $this->ws, 'invoice' => $trap->id])
        ->assertSee(['TPM-0001', 'Tidak cocok', 'C-1 Harga Kasa steril 16×16 cm: ditagih Rp8.000, harga pesanan Rp7.500.', 'Kembalikan ke pemasok'])
        ->assertDontSee('Ajukan pembayaran')
        ->call('submit')
        ->call('openReturn')
        ->set('reason', 'Harga kasa tidak sesuai pesanan PO-0001')
        ->call('returnInvoice');

    expect($trap->refresh()->status)->toBe(SupplierInvoiceStatus::Returned);

    // Tagihan alat tulis: barang diterima dulu di Gudang Umum, lalu cocok → ajukan → setujui → bayar.
    asSimRole($this->ws, SimRole::GeneralWarehouse, function () {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0002')->firstOrFail();
        app(ReceiveGoods::class)->handle($order, [['line_id' => $order->lines->first()->id, 'delivered' => 10, 'accepted' => 10]]);
    });

    Livewire::actingAs($this->student)->test(SupplierInvoiceIndex::class, ['workspace' => $this->ws])
        ->assertSee(['TPM-0001', 'Dikembalikan ke pemasok'])
        ->call('openIncoming', 1)
        ->call('recordInvoice');

    $invoice = inWorkspace($this->ws, fn () => SimSupplierInvoice::query()->where('supplier_invoice_number', 'TATS-0092')->firstOrFail());

    Livewire::actingAs($this->student)->test(SupplierInvoiceShow::class, ['workspace' => $this->ws, 'invoice' => $invoice->id])
        ->assertSee(['TPM-0002', 'Cocok', 'Ajukan pembayaran', 'Bagian Umum'])
        ->call('submit');
    expect($invoice->refresh()->status)->toBe(SupplierInvoiceStatus::Submitted);

    finUiAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(SupplierInvoiceShow::class, ['workspace' => $this->ws, 'invoice' => $invoice->id])
        ->assertDontSee('Kembalikan ke pemasok')
        ->call('openApprove')
        ->call('approve');
    expect($invoice->refresh()->status)->toBe(SupplierInvoiceStatus::Approved);

    finUiAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(SupplierInvoiceShow::class, ['workspace' => $this->ws, 'invoice' => $invoice->id])
        ->call('openPay')
        ->set('reference', 'TRF-SIM-0001')
        ->call('pay')
        ->assertSee('BKK-0001');

    $payment = inWorkspace($this->ws, fn () => SimSupplierPayment::query()->firstOrFail());
    expect($invoice->refresh()->status)->toBe(SupplierInvoiceStatus::Paid);

    Livewire::actingAs($this->student)->test(SupplierInvoiceIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'belanja')
        ->assertSee(['BKK-0001', 'TRF-SIM-0001', 'Rp550.000'])
        ->set('tab', 'utang')
        ->assertSee('Tidak ada utang pemasok');

    Livewire::actingAs($this->student)->test(BudgetIndex::class, ['workspace' => $this->ws])
        ->assertSee(['BKK-0001', 'Rp550.000', 'Rp6.650.000']);

    $this->actingAs($this->student)->get(route('sim.finance.payment.print', [$this->ws, $payment->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Bukti Kas Keluar', 'BKK-0001', 'Toko Alat Tulis Simulasi', 'PO-0002']);
    $this->actingAs($this->student)->get(route('sim.finance.invoices.print', [$this->ws, 'tab' => 'register']))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Register Tagihan Pemasok', 'TPM-0001', 'TPM-0002', 'BKK-0001', 'Tidak cocok', 'Cocok']);
    $this->actingAs($this->student)->get(route('sim.finance.invoices.print', [$this->ws, 'tab' => 'utang']))
        ->assertOk()->assertSee(['Daftar Utang Pemasok', 'Tidak ada utang pemasok.']);
});

it('dosen pengampu membaca semua halaman keuangan tanpa tombol ubah', function () {
    foreach (['sim.finance.setup', 'sim.finance.budgets', 'sim.finance.invoices'] as $route) {
        $this->actingAs($this->lecturer)->get(route($route, $this->ws))
            ->assertOk()
            ->assertDontSee(['Tambah akun', 'Susun usulan', 'Catat tagihan lain']);
    }

    $budget = inWorkspace($this->ws, fn () => SimBudget::query()->where('budget_number', 'ANG-0001')->firstOrFail());
    $this->actingAs($this->lecturer)->get(route('sim.finance.budget', [$this->ws, $budget->id]))
        ->assertOk()->assertSee(['ANG-0001', 'Belanja BMHP rutin'])->assertDontSee('Setujui');
    $this->actingAs($this->lecturer)->get(route('sim.finance.budget.create', $this->ws))->assertForbidden();
});
