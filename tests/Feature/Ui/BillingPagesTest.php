<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\BillStatus;
use App\Enums\SimRole;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Billing\BillShow;
use App\Livewire\Simulation\Billing\CashSummary;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use Livewire\Livewire;

beforeEach(function () {
    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::Cashier]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::FrontDesk, SimRole::Executive] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    session(['sim_role.'.$this->ws->id => SimRole::Cashier->value]);
});

function historyVisit(SimWorkspace $ws, string $rm): SimVisit
{
    return inWorkspace($ws, fn () => SimVisit::query()->whereRelation('patient', 'rm_number', $rm)->sole());
}

it('menampilkan menu Keuangan hanya untuk peran yang berhak', function () {
    $this->actingAs($this->student)->get(route('sim.home', $this->ws))
        ->assertOk()->assertSee('Keuangan (U-05B)')->assertSee('Tagihan &amp; Kasir', false)->assertSee('Rekap Kas');

    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value])
        ->get(route('sim.home', $this->ws))->assertOk()->assertDontSee('Keuangan (U-05B)');

    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value])
        ->get(route('sim.billing', $this->ws))->assertForbidden();
});

it('menampilkan kunjungan riwayat yang siap ditagih lalu membuat tagihannya', function () {
    $visit = historyVisit($this->ws, 'SIM-000002');

    $this->actingAs($this->student)->get(route('sim.billing', $this->ws))
        ->assertOk()
        ->assertSee('Siap ditagih')
        ->assertSee($visit->visit_number)
        ->assertSee('Rp190.000')
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');

    $page = Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])
        ->call('generate', $visit->id);

    $bill = inWorkspace($this->ws, fn () => SimBill::query()->where('sim_visit_id', $visit->id)->sole());
    $page->assertRedirect(route('sim.billing.show', [$this->ws, $bill->id]));

    expect($bill->status)->toBe(BillStatus::Open)->and((float) $bill->total_amount)->toBe(190000.0);
});

it('memfinalisasi, menerima pembayaran tunai, dan menampilkan kuitansi dari halaman tagihan', function () {
    $visit = historyVisit($this->ws, 'SIM-000002');
    Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])->call('generate', $visit->id);
    $bill = inWorkspace($this->ws, fn () => SimBill::query()->where('sim_visit_id', $visit->id)->sole());

    $page = Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->assertSee('Rincian layanan')
        ->assertSee('Finalisasi tagihan')
        ->call('finalize')
        ->assertSee('Terima pembayaran')
        ->call('openPayment')
        ->assertSet('method', 'cash')
        ->assertSet('amount', '190000')
        ->set('amount', '50000')
        ->call('pay')
        ->assertHasNoErrors()
        ->assertSee('Dibayar sebagian');

    $page->call('openPayment')->assertSet('amount', '140000')->set('method', 'non_cash')->call('pay');

    expect($bill->refresh()->status)->toBe(BillStatus::Paid)->and($bill->balance())->toBe(0.0);

    $payment = inWorkspace($this->ws, fn () => SimPayment::query()->where('sim_bill_id', $bill->id)->orderBy('id')->firstOrFail());

    $this->actingAs($this->student)->get(route('sim.billing.receipt', [$this->ws, $payment->id]))
        ->assertOk()
        ->assertSee('Kuitansi Pembayaran')
        ->assertSee($payment->receipt_number)
        ->assertSee('Rp50.000')
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');

    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value])
        ->get(route('sim.billing.receipt', [$this->ws, $payment->id]))->assertForbidden();
});

it('menolak "dijamin penjamin" untuk pasien umum dari form pembayaran', function () {
    $visit = historyVisit($this->ws, 'SIM-000002');
    Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])->call('generate', $visit->id);
    $bill = inWorkspace($this->ws, fn () => SimBill::query()->where('sim_visit_id', $visit->id)->sole());

    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->call('finalize')
        ->call('openPayment')
        ->set('method', 'guarantor')
        ->call('pay');

    expect($bill->refresh()->status)->toBe(BillStatus::Final);
});

it('membolehkan Pimpinan mengoreksi pembayaran dengan alasan', function () {
    $visit = historyVisit($this->ws, 'SIM-000002');
    Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])->call('generate', $visit->id);
    $bill = inWorkspace($this->ws, fn () => SimBill::query()->where('sim_visit_id', $visit->id)->sole());
    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->call('finalize')->call('openPayment')->call('pay');
    $payment = inWorkspace($this->ws, fn () => SimPayment::query()->where('sim_bill_id', $bill->id)->sole());

    session(['sim_role.'.$this->ws->id => SimRole::Executive->value]);

    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->assertSee('Koreksi')
        ->assertDontSeeHtml('wire:click="openPayment"')
        ->call('openCorrection', $payment->id)
        ->set('correctionReason', '')
        ->call('correct')
        ->assertHasErrors('correctionReason')
        ->set('correctionReason', 'Salah input nominal (latihan)')
        ->call('correct')
        ->assertHasNoErrors()
        ->assertSee('Salah input nominal (latihan)');

    expect($bill->refresh()->status)->toBe(BillStatus::Final)
        ->and(inWorkspace($this->ws, fn () => SimPayment::query()->where('sim_bill_id', $bill->id)->count()))->toBe(2);
});

it('menampilkan rekap kas dan versi cetaknya dengan angka yang sama', function () {
    $visit = historyVisit($this->ws, 'SIM-000002');
    Livewire::actingAs($this->student)->test(BillIndex::class, ['workspace' => $this->ws])->call('generate', $visit->id);
    $bill = inWorkspace($this->ws, fn () => SimBill::query()->where('sim_visit_id', $visit->id)->sole());
    Livewire::actingAs($this->student)->test(BillShow::class, ['workspace' => $this->ws, 'bill' => $bill->id])
        ->call('finalize')->call('openPayment')->call('pay');

    Livewire::actingAs($this->student)->test(CashSummary::class, ['workspace' => $this->ws])
        ->assertSee('Rekap kas harian')
        ->assertSee('Rp190.000')
        ->set('date', now()->subDay()->toDateString())
        ->assertSee('Belum ada penerimaan pada tanggal ini');

    $this->actingAs($this->student)->get(route('sim.billing.cash.print', [$this->ws, 'tanggal' => now()->toDateString()]))
        ->assertOk()
        ->assertSee('Rekap Kas Harian')
        ->assertSee('Rp190.000')
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
});

it('membuka halaman keuangan dalam mode baca untuk dosen pengampu', function () {
    $this->actingAs($this->lecturer)->get(route('sim.billing', $this->ws))
        ->assertOk()
        ->assertSee('Menunggu kasir')
        ->assertDontSee('Buat tagihan');
});
