<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Actions\Simulation\Ledger\DecideJournal;
use App\Actions\Simulation\Ledger\PostJournals;
use App\Actions\Simulation\Ledger\ProposeJournals;
use App\Actions\Simulation\Ledger\SaveGeneralJournal;
use App\Actions\Simulation\Ledger\SubmitGeneralJournal;
use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Actions\Simulation\Payroll\DecidePayroll;
use App\Actions\Simulation\Payroll\PayPayroll;
use App\Actions\Simulation\Payroll\PreparePayroll;
use App\Actions\Simulation\Payroll\SubmitPayroll;
use App\Enums\AccountingPeriodStatus;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Grading\WorkSummary;
use App\Livewire\Simulation\Finance\StatementIndex;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\Simulation\SimCostCenter;
use App\Models\SimWorkspace;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;

/*
 * Halaman Laporan Keuangan U-05B (langkah 24-5c): pilih bulan, empat laporan, LK-1–LK-8 dengan catatan peringatan,
 * ajukan → tetapkan/kembalikan, laporan final LKB- dari angka beku, cetak & ekspor; kunci jawaban & hasil kerja.
 * Tanggal uji 15 Feb 2027 → bulan lalu Januari 2027.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FinanceOfficer]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::Approver, SimRole::Cashier, SimRole::Executive, SimRole::HrOfficer] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }

    $this->actingAs($this->student);
});

function spAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

/** Januari lengkap: gaji disetujui & dibayar, penyusutan ditetapkan, jurnal umum utilitas, semua dokumen diposting. */
function spCompleteJanuary(SimWorkspace $ws): void
{
    asSimRole($ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01'));
    $payroll = asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SubmitPayroll::class)->handle(app(PreparePayroll::class)->handle('2027-01')));
    $payroll = asSimRole($ws, SimRole::Approver, fn () => app(DecidePayroll::class)->handle($payroll->refresh(), true));
    asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PayPayroll::class)->handle($payroll));
    asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));

    $draft = asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, [
        'journal_date' => '2027-01-20',
        'description' => 'Pembayaran tagihan listrik, air & kebersihan',
        'support_note' => 'Tagihan utilitas tiruan UTL-SIM-0001',
        'lines' => [
            ['account_id' => SimAccount::query()->where('code', '5.2.02')->value('id'), 'cost_center_id' => SimCostCenter::query()->where('code', 'PB-10')->value('id'), 'debit' => 4800000, 'credit' => 0],
            ['account_id' => SimAccount::query()->where('code', '1.1.02')->value('id'), 'cost_center_id' => null, 'debit' => 0, 'credit' => 4800000],
        ],
    ]));
    $submitted = asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SubmitGeneralJournal::class)->handle($draft));
    asSimRole($ws, SimRole::Approver, fn () => app(DecideJournal::class)->approve($submitted));

    asSimRole($ws, SimRole::FinanceOfficer, function () {
        $result = app(ProposeJournals::class)->handle(null, '2027-01', null);
        app(PostJournals::class)->handle(array_map(fn ($journal) => $journal->id, $result->created));
    });
}

it('menu Laporan Keuangan tampil di antara Buku Besar dan Penggajian; LK-2 memblokir selama dokumen belum dijurnal; Kasir ditolak', function () {
    spAs($this->ws, SimRole::FinanceOfficer);
    $this->get(route('sim.finance.statements', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Buku Besar', 'Laporan Keuangan', 'Penggajian', 'Klaim Penjamin'])
        ->assertSee(['Januari 2027', 'LK-1', 'LK-2', 'Memblokir', 'Neraca saldo', 'Ajukan penetapan', 'Laba rugi ≠ realisasi anggaran']);

    // Bulan berjalan = laporan sementara, tanpa tombol ajukan.
    Livewire::test(StatementIndex::class, ['workspace' => $this->ws])
        ->set('month', '2027-02')
        ->assertSee('Laporan sementara')
        ->assertDontSee('Ajukan penetapan');

    spAs($this->ws, SimRole::Cashier);
    $this->get(route('sim.finance.statements', $this->ws))->assertForbidden();

    spAs($this->ws, SimRole::Executive);
    $this->get(route('sim.finance.statements', $this->ws))->assertOk()->assertDontSee('Ajukan penetapan');
    $this->actingAs($this->lecturer)->get(route('sim.finance.statements', $this->ws))->assertOk()->assertDontSee('Ajukan penetapan');
});

it('Januari lengkap: empat laporan, ajukan → kembalikan beralasan → ajukan → tetapkan LKB-2027-01; cetak, ekspor, kunci jawaban, hasil kerja', function () {
    spCompleteJanuary($this->ws);

    spAs($this->ws, SimRole::FinanceOfficer);
    $page = Livewire::test(StatementIndex::class, ['workspace' => $this->ws])
        ->assertSet('month', '2027-01')
        ->assertSee(['Rp1.555.000', 'Rp119.798.750', 'Defisit', 'Rp488.851.250', 'Neraca seimbang'])
        ->set('tab', 'laba-rugi')->assertSee(['Per pusat biaya', '5.2.01'])
        ->set('tab', 'neraca')->assertSee(['Surplus/defisit kumulatif sejak saldo awal', 'Jumlah kewajiban + ekuitas'])
        ->set('tab', 'arus-kas')->assertSee(['Saldo awal kas &amp; bank', 'Rp470.200.000', 'sama dengan'], false);

    $page->call('submit')->assertHasNoErrors()->assertSee('Diajukan, menunggu penetapan');
    expect(inWorkspace($this->ws, fn () => SimAccountingPeriod::query()->where('period', '2027-01')->value('status')))->toBe(AccountingPeriodStatus::Submitted);

    spAs($this->ws, SimRole::Approver);
    Livewire::test(StatementIndex::class, ['workspace' => $this->ws])
        ->call('openDecision', 'return-statements')
        ->call('returnStatements')->assertHasErrors('decisionNote')
        ->set('decisionNote', 'Periksa ulang catatan penyusutan')
        ->call('returnStatements')->assertHasNoErrors();

    spAs($this->ws, SimRole::FinanceOfficer);
    Livewire::test(StatementIndex::class, ['workspace' => $this->ws])
        ->assertSee('Dikembalikan Pemberi Persetujuan')
        ->call('submit')->assertHasNoErrors();

    spAs($this->ws, SimRole::Approver);
    Livewire::test(StatementIndex::class, ['workspace' => $this->ws])
        ->assertDontSee('Ajukan penetapan')
        ->call('openDecision', 'approve-statements')
        ->call('approve')
        ->assertHasNoErrors()
        ->assertSee(['LKB-2027-01', 'Ditetapkan', 'Laporan yang sudah ditetapkan']);

    $this->get(route('sim.finance.statements.print', [$this->ws, '2027-01']))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Neraca Saldo Januari 2027', 'Laba Rugi Januari 2027', 'Neraca Januari 2027', 'Arus Kas Januari 2027', 'LKB-2027-01', 'LK-8']);
    $this->get(route('sim.finance.statements.export', [$this->ws, '2027-01', 'xlsx']))->assertOk()->assertDownload();
    $this->get(route('sim.finance.statements.export', [$this->ws, '2027-01', 'csv']))->assertOk()->assertDownload();

    // Kunci jawaban: gaji dibayar & laporan ditetapkan sesuai; jurnal umum sesuai.
    $rows = collect(inWorkspace($this->ws, fn () => (new AnswerKey($this->ws->refresh()))->checks()))->keyBy('key');
    expect($rows['u05b.payroll']['status'])->toBe('match')
        ->and($rows['u05b.general_journal']['status'])->toBe('match')
        ->and($rows['u05b.journal_sources']['status'])->toBe('match')
        ->and($rows['u05b.financial_statements']['status'])->toBe('match')
        ->and($rows['u05b.claim_jkn']['status'])->toBe('pending')
        ->and($rows['u05b.claim_insurance']['status'])->toBe('pending');

    $outputs = collect(inWorkspace($this->ws, fn () => (new WorkSummary($this->ws))->outputs()))->pluck('value', 'label');
    expect($outputs['Daftar gaji dibayar (U-05B)'])->toBe(1)
        ->and($outputs['Jurnal umum disetujui (U-05B)'])->toBe(1)
        ->and($outputs['Laporan keuangan ditetapkan (U-05B)'])->toBe(1)
        ->and($outputs['Jurnal diposting (U-05B)'])->toBeGreaterThan(0);
});
