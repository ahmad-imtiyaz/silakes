<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Enums\PayrollGroup;
use App\Enums\PayrollStatus;
use App\Enums\SimRole;
use App\Livewire\Simulation\Finance\CostSheetShow;
use App\Livewire\Simulation\Finance\JournalIndex;
use App\Livewire\Simulation\Finance\PayrollIndex;
use App\Livewire\Simulation\Finance\PayrollShow;
use App\Livewire\Simulation\Hr\EmployeeShow;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPayroll;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/*
 * Halaman Penggajian U-05B (langkah 24-5a): daftar gaji, detail + PG-1–PG-4, alur ajukan → setujui → bayar →
 * setor, cetak daftar gaji/slip/BKK, ekspor, isian gaji di Data Pegawai, tarik gaji di lembar biaya.
 * Tanggal uji 15 Feb 2027 → bulan lalu Januari 2027.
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

    foreach ([SimRole::Approver, SimRole::Cashier, SimRole::HrOfficer, SimRole::UnitHead] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function ppAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

/** Rekap lembur Januari diteruskan Bagian SDM, lalu daftar gaji Januari disusun lewat halaman. */
function ppPrepared(SimWorkspace $ws, $student): SimPayroll
{
    test()->actingAs($student);
    asSimRole($ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01'));

    ppAs($ws, SimRole::FinanceOfficer);
    Livewire::actingAs($student)->test(PayrollIndex::class, ['workspace' => $ws])
        ->call('openPrepare')
        ->assertSet('period', '2027-01')
        ->call('prepare')
        ->assertHasNoErrors()
        ->assertRedirect();

    return inWorkspace($ws, fn () => SimPayroll::query()->latest('id')->firstOrFail());
}

it('menu Penggajian tampil setelah Buku Besar untuk Bagian Keuangan & Pemberi Persetujuan; peran lain ditolak; dosen membaca', function () {
    ppAs($this->ws, SimRole::FinanceOfficer);
    $this->actingAs($this->student)->get(route('sim.finance.payrolls', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Jurnal', 'Buku Besar', 'Penggajian'])
        ->assertSee(['Susun daftar gaji', 'Belum ada daftar gaji', 'Iuran latihan', 'Pajak latihan']);

    ppAs($this->ws, SimRole::Approver);
    $this->actingAs($this->student)->get(route('sim.finance.payrolls', $this->ws))->assertOk()->assertDontSee('Susun daftar gaji');

    foreach ([SimRole::Cashier, SimRole::HrOfficer] as $role) {
        ppAs($this->ws, $role);
        $this->actingAs($this->student)->get(route('sim.finance.payrolls', $this->ws))->assertForbidden();
    }

    $this->actingAs($this->lecturer)->get(route('sim.finance.payrolls', $this->ws))->assertOk()->assertSee('Mode lihat')->assertDontSee('Susun daftar gaji');
});

it('susun → ajukan → setujui → bayar → setor potongan, dengan angka kunci jawaban, cetak, dan ekspor', function () {
    $payroll = ppPrepared($this->ws, $this->student);

    ppAs($this->ws, SimRole::FinanceOfficer);
    $page = Livewire::actingAs($this->student)->test(PayrollShow::class, ['workspace' => $this->ws, 'payroll' => $payroll->id])
        ->assertSee(['DG-2027-01', 'Januari 2027', 'PG-1', 'PG-2', 'PG-3', 'PG-4', 'Rp114.050.000', 'Rp425.000', 'Rp114.475.000', 'Rp110.403.500', 'Beban per pusat biaya'])
        ->assertDontSee('Cetak semua slip');

    // Slip belum bisa dicetak sebelum disetujui.
    $this->actingAs($this->student)->get(route('sim.finance.payroll.slips', [$this->ws, $payroll->id]))->assertNotFound();

    $page->call('submit')->assertSee('Menunggu persetujuan');

    ppAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(PayrollShow::class, ['workspace' => $this->ws, 'payroll' => $payroll->id])
        ->assertDontSee('Hitung ulang')
        ->call('openDialog', 'return-payroll')
        ->call('returnPayroll')
        ->assertHasErrors('reason')
        ->call('openDialog', 'approve-payroll')
        ->call('approve')
        ->assertHasNoErrors()
        ->assertSee(['Disetujui', 'Cetak semua slip']);

    ppAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(PayrollShow::class, ['workspace' => $this->ws, 'payroll' => $payroll->id])
        ->call('pay')
        ->assertSee('Setor potongan')
        ->call('remit')
        ->assertSee('Selesai: gaji dibayar dan potongan disetor');

    $payroll->refresh();
    expect($payroll->status)->toBe(PayrollStatus::Paid)
        ->and($payroll->payment_number)->toStartWith('BKK-')
        ->and($payroll->remittance_number)->toStartWith('BKK-');

    $this->actingAs($this->student)->get(route('sim.finance.payroll.print', [$this->ws, $payroll->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Daftar Gaji', 'DG-2027-01', 'Rp110.403.500', 'Beban per pusat biaya']);
    $this->actingAs($this->student)->get(route('sim.finance.payroll.slips', [$this->ws, $payroll->id]))
        ->assertOk()->assertSee(['Slip Gaji', 'PGW-005', 'PGW-016', 'Rp6.902.500', 'Rp3.950.000']);

    $teguh = inWorkspace($this->ws, fn () => $payroll->lines()->where('employee_number', 'PGW-016')->value('id'));
    $this->actingAs($this->student)->get(route('sim.finance.payroll.slips', [$this->ws, $payroll->id, 'baris' => $teguh]))
        ->assertOk()->assertSee(['PGW-016', 'Rp4.070.000', 'Rp3.950.000'])->assertDontSee('PGW-005');

    $this->actingAs($this->student)->get(route('sim.finance.payroll.voucher', [$this->ws, $payroll->id, 'gaji']))
        ->assertOk()->assertSee(['Bukti Kas Keluar', $payroll->payment_number, 'Rp110.403.500']);
    $this->actingAs($this->student)->get(route('sim.finance.payroll.voucher', [$this->ws, $payroll->id, 'setoran']))
        ->assertOk()->assertSee([$payroll->remittance_number, 'Rp4.071.500']);

    $this->actingAs($this->student)->get(route('sim.finance.payroll.export', [$this->ws, $payroll->id, 'csv']))
        ->assertOk()->assertDownload();

    // Jurnal: daftar gaji, pembayaran, dan setoran menunggu dijurnal dan menaut ke halaman daftar gaji.
    Livewire::actingAs($this->student)->test(JournalIndex::class, ['workspace' => $this->ws])
        ->set('month', '2027-01')
        ->assertSee(['DG-2027-01'])
        ->assertSeeHtml(route('sim.finance.payroll', [$this->ws, $payroll->id]));

    // Cetak ditolak untuk Kasir.
    ppAs($this->ws, SimRole::Cashier);
    $this->actingAs($this->student)->get(route('sim.finance.payroll.print', [$this->ws, $payroll->id]))->assertForbidden();
});

it('batalkan daftar gaji draf wajib beralasan, lalu bulan yang sama bisa disusun ulang dengan nomor berikutnya', function () {
    $payroll = ppPrepared($this->ws, $this->student);

    ppAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(PayrollShow::class, ['workspace' => $this->ws, 'payroll' => $payroll->id])
        ->call('openDialog', 'cancel-payroll')
        ->call('cancel')
        ->assertHasErrors('reason')
        ->set('reason', 'Salah bulan, disusun ulang')
        ->call('cancel')
        ->assertHasNoErrors()
        ->assertSee('Dibatalkan');

    Livewire::actingAs($this->student)->test(PayrollIndex::class, ['workspace' => $this->ws])
        ->call('openPrepare')
        ->call('prepare')
        ->assertRedirect();

    expect(inWorkspace($this->ws, fn () => SimPayroll::query()->latest('id')->value('payroll_number')))->toBe('DG-2027-01-2');
});

it('isian gaji di Data Pegawai: Bagian SDM mengubah, dosen membaca, Kepala Unit tidak melihat angka gaji', function () {
    $nita = inWorkspace($this->ws, fn () => SimEmployee::query()->where('employee_number', 'PGW-016')->firstOrFail());

    ppAs($this->ws, SimRole::HrOfficer);
    Livewire::actingAs($this->student)->test(EmployeeShow::class, ['workspace' => $this->ws, 'employee' => $nita->id])
        ->assertSee(['Kelompok penggajian', 'Gaji pokok (fiktif)'])
        ->call('openEmployeeForm', $nita->id)
        ->assertSet('formPayrollGroup', PayrollGroup::Salary->value)
        ->set('formBaseSalary', '3600000')
        ->set('formAllowance', '600000')
        ->call('saveEmployee')
        ->assertHasNoErrors()
        ->set('lifecycleTab', 'gaji')
        ->assertSee('Belum ada daftar gaji yang memuat pegawai ini');

    expect((float) $nita->refresh()->base_salary)->toBe(3600000.0)->and((float) $nita->allowance)->toBe(600000.0);

    ppAs($this->ws, SimRole::UnitHead);
    $this->actingAs($this->student)->get(route('sim.hr.employee', [$this->ws, $nita->id]))
        ->assertOk()->assertDontSee(['Kelompok penggajian', 'Rp3.600.000']);

    $this->actingAs($this->lecturer)->get(route('sim.hr.employee', [$this->ws, $nita->id]))
        ->assertOk()->assertSee(['Kelompok penggajian', 'Rp3.600.000']);
});

it('lembar biaya menarik gaji & tunjangan dari daftar gaji yang disetujui, tanpa lembur', function () {
    $payroll = ppPrepared($this->ws, $this->student);
    $center = inWorkspace($this->ws, fn () => SimCostCenter::query()->where('code', 'PB-04')->firstOrFail());

    ppAs($this->ws, SimRole::FinanceOfficer);
    $form = Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->set('costCenter', (string) $center->id)
        ->set('period', '2027-01')
        ->call('addPayroll')
        ->assertDispatched('toast-show');
    expect(collect($form->get('lines'))->where('source', 'payroll'))->toBeEmpty();

    Livewire::actingAs($this->student)->test(PayrollShow::class, ['workspace' => $this->ws, 'payroll' => $payroll->id])->call('submit');
    ppAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(PayrollShow::class, ['workspace' => $this->ws, 'payroll' => $payroll->id])->call('approve');

    ppAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(CostSheetShow::class, ['workspace' => $this->ws])
        ->set('costCenter', (string) $center->id)
        ->set('period', '2027-01')
        ->call('addPayroll')
        ->assertSee(['Gaji &amp; tunjangan (penggajian)', 'Dari daftar gaji DG-2027-01', 'tanpa lembur'], false);
});
