<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimRole;
use App\Livewire\Simulation\Finance\FinanceSetupIndex;
use App\Livewire\Simulation\Finance\GeneralJournalForm;
use App\Livewire\Simulation\Finance\JournalIndex;
use App\Livewire\Simulation\Finance\JournalShow;
use App\Livewire\Simulation\Finance\LedgerIndex;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalMapping;
use App\Models\SimWorkspace;
use Livewire\Livewire;

/*
 * Halaman U-05B pengembangan (langkah 24-3): Jurnal, Buku Besar, tab Pemetaan jurnal, cetak & ekspor.
 * Tanggal uji 15 Feb 2027 → saldo awal SA-0001 per 1 Jan 2027.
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

    foreach ([SimRole::Cashier, SimRole::Approver, SimRole::GeneralWarehouse] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function lpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function lpAccountId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimAccount::query()->where('code', $code)->value('id'));
}

it('menu Jurnal & Buku Besar tampil setelah Rekonsiliasi untuk Bagian Keuangan dan Pemberi Persetujuan saja', function () {
    lpAs($this->ws, SimRole::FinanceOfficer);
    $this->actingAs($this->student)->get(route('sim.finance.journals', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Rekonsiliasi &amp; Laporan', 'Jurnal', 'Buku Besar'], false)
        // 3 dokumen riwayat Februari + 14 dokumen kasus klaim Januari (7 tagihan + 7 pembayaran penjamin).
        ->assertSee(['Belum dijurnal', 'TG-202701-0001', 'TG-202702-0001', 'Usulkan semua (17)']);

    lpAs($this->ws, SimRole::Approver);
    $this->actingAs($this->student)->get(route('sim.finance.ledger', $this->ws))->assertOk()->assertSee(['Buku besar per akun', '1.1.01 Kas']);
    $this->actingAs($this->student)->get(route('sim.finance.journals', $this->ws))->assertOk()->assertDontSee('Usulkan semua');
    $this->actingAs($this->student)->get(route('sim.finance.journal.create', $this->ws))->assertForbidden();

    // Kasir tidak membuka jurnal, buku besar, maupun cetakannya.
    lpAs($this->ws, SimRole::Cashier);
    foreach ([route('sim.finance.journals', $this->ws), route('sim.finance.ledger', $this->ws), route('sim.finance.ledger.print', [$this->ws, 'neraca-saldo'])] as $url) {
        $this->actingAs($this->student)->get($url)->assertForbidden();
    }
    $this->actingAs($this->student)->get(route('sim.finance.reconciliation', $this->ws))->assertOk()->assertDontSee('Buku Besar');

    // Dosen membaca tanpa tombol tindakan.
    $this->actingAs($this->lecturer)->get(route('sim.finance.journals', $this->ws))->assertOk()->assertSee('Mode lihat')->assertDontSee('Usulkan semua');
});

it('usulkan semua → periksa → posting, lalu buku besar & neraca saldo memuat jurnalnya', function () {
    lpAs($this->ws, SimRole::FinanceOfficer);

    Livewire::actingAs($this->student)->test(JournalIndex::class, ['workspace' => $this->ws])
        ->assertSee(['Dokumen sumber belum dijurnal', 'Tagihan pasien'])
        ->set('month', '2027-02') // kasus klaim Januari tidak ikut
        ->call('proposeAll')
        ->assertSee(['Usulan menunggu posting', '3 usulan', '1.2.01 Piutang pasien', 'Posting semua (3)'])
        ->assertSee('Semua dokumen sudah dijurnal')
        ->call('postAll')
        ->assertDontSee('Usulan menunggu posting')
        ->set('tab', 'daftar')
        ->assertSee(['JU-0001', 'JU-0003', 'Terposting'])
        ->assertDontSee('SA-0001') // saldo awal ada di Januari; daftar dibuka pada bulan berjalan
        ->set('period', '')
        ->assertSee(['SA-0001', 'Saldo awal']);

    $journal = inWorkspace($this->ws, fn () => SimJournal::query()->where('journal_number', 'JU-0002')->sole());
    expect($journal->source_number)->toBe('KW-202702-0001');

    Livewire::actingAs($this->student)->test(LedgerIndex::class, ['workspace' => $this->ws])
        ->set('period', '2027-02')
        ->set('accountId', (string) lpAccountId($this->ws, '1.2.01'))
        ->assertSee(['1.2.01 Piutang pasien', 'JU-0001', 'TG-202702-0001', 'Saldo berlawanan dengan saldo normal'])
        ->set('tab', 'neraca-saldo')
        ->assertSee(['Neraca saldo Februari 2027', 'Seimbang', rupiah(25200000)]);

    // Cetak & ekspor membaca angka yang sama.
    $this->actingAs($this->student)->get(route('sim.finance.ledger.print', [$this->ws, 'neraca-saldo', 'periode' => '2027-02']))
        ->assertOk()->assertSee(['Neraca Saldo Februari 2027', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Ya, debit = kredit']);
    $csv = $this->actingAs($this->student)->get(route('sim.finance.ledger.export', [$this->ws, 'buku-jurnal', 'csv', 'periode' => '2027-02']))->assertOk();
    expect($csv->streamedContent() ?: $csv->getContent())->toContain('JU-0003')->toContain('DATA SIMULASI');
    $this->actingAs($this->student)->get(route('sim.finance.ledger.print', [$this->ws, 'buku-besar', 'periode' => '2027-02', 'akun' => lpAccountId($this->ws, '1.1.01')]))
        ->assertOk()->assertSee(['Buku Besar 1.1.01 Kas', 'Saldo awal', 'JU-0002']);
    $this->actingAs($this->student)->get(route('sim.finance.journal.print', [$this->ws, $journal->id]))
        ->assertOk()->assertSee(['Bukti Jurnal', 'JU-0002', 'KW-202702-0001', 'DATA SIMULASI – BUKAN DATA PASIEN NYATA']);
});

it('jurnal umum dari kasus utilitas: susun → ajukan → Pemberi Persetujuan menyetujui → jurnal balik', function () {
    lpAs($this->ws, SimRole::FinanceOfficer);
    $center = inWorkspace($this->ws, fn () => SimCostCenter::query()->where('code', 'PB-10')->value('id'));

    Livewire::actingAs($this->student)->test(JournalIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'umum')
        ->assertSee(['Kasus latihan jurnal umum', 'UTL-SIM-0001', rupiah(4800000), 'Belum disusun', 'Susun dari kasus ini'])
        ->assertDontSee('5.2.02');

    $form = Livewire::withQueryParams(['kasus' => 'utilities'])->actingAs($this->student)->test(GeneralJournalForm::class, ['workspace' => $this->ws])
        ->assertSet('journalDate', '2027-01-20')
        ->assertSet('supportNote', 'Dokumen tiruan UTL-SIM-0001')
        ->set('rows.0.account_id', (string) lpAccountId($this->ws, '5.2.02'))
        ->set('rows.0.cost_center_id', (string) $center)
        ->set('rows.0.debit', '4800000')
        ->set('rows.1.account_id', (string) lpAccountId($this->ws, '1.1.02'))
        ->set('rows.1.credit', '4500000')
        ->assertSee('Selisih '.rupiah(300000))
        ->call('save')
        ->assertNoRedirect();

    $form->set('rows.1.credit', '4800000')->assertSee('Seimbang')->call('save', true)->assertRedirect();

    $journal = inWorkspace($this->ws, fn () => SimJournal::query()->where('kind', JournalKind::General->value)->sole());
    expect($journal->status)->toBe(JournalStatus::Submitted)->and($journal->journal_number)->toBe('JU-0001');

    lpAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(JournalShow::class, ['workspace' => $this->ws, 'journal' => $journal->id])
        ->assertSee(['Menunggu persetujuan', '5.2.02', 'PB-10 ', 'Setujui'])
        ->call('openDialog', 'reject-journal')
        ->call('reject')
        ->assertHasErrors(['reason'])
        ->call('openDialog', 'approve-journal')
        ->call('approve')
        ->assertSee('Terposting');

    lpAs($this->ws, SimRole::FinanceOfficer);
    Livewire::actingAs($this->student)->test(JournalShow::class, ['workspace' => $this->ws, 'journal' => $journal->id])
        ->assertSee('Ajukan jurnal balik')
        ->call('openDialog', 'reverse-journal')
        ->set('reason', 'Tagihan utilitas ternyata untuk bulan berjalan')
        ->call('requestReversal')
        ->assertRedirect();

    $reversal = inWorkspace($this->ws, fn () => SimJournal::query()->where('kind', JournalKind::Reversal->value)->sole());
    expect($reversal->journal_number)->toBe('JU-0002')->and($reversal->journal_date->toDateString())->toBe('2027-02-15');

    Livewire::actingAs($this->student)->test(JournalIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'umum')
        ->assertSee(['Sudah disusun', 'JU-0002', 'Jurnal balik', 'Menunggu persetujuan']);
});

it('tab Pemetaan jurnal: Bagian Keuangan mengubah pemetaan, jenis akun salah ditolak, peran lain hanya melihat', function () {
    lpAs($this->ws, SimRole::FinanceOfficer);

    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'pemetaan')
        ->assertSee(['Pemetaan akun jurnal', 'Kas tunai', 'Akumulasi penyusutan', 'Kerugian penghapusan aset'])
        ->call('saveMapping', 'cash', (string) lpAccountId($this->ws, '1.2.01'))
        ->assertDispatched('toast-show', fn ($event, $params) => str_contains(json_encode($params), 'harus memakai akun berjenis Kas'))
        ->call('saveMapping', 'cash', (string) lpAccountId($this->ws, '1.1.02'));

    expect(inWorkspace($this->ws, fn () => SimJournalMapping::query()->where('key', 'cash')->sole()->account->code))->toBe('1.1.02');

    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->assertSee(['Saldo normal', 'Kredit'])
        ->call('openAccount', lpAccountId($this->ws, '1.3.02'))
        ->assertSet('accountNormal', 'credit')
        ->call('saveAccount');

    expect(inWorkspace($this->ws, fn () => SimAccount::query()->where('code', '1.3.02')->sole()->normalSide()->value))->toBe('credit');

    lpAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(FinanceSetupIndex::class, ['workspace' => $this->ws])
        ->set('tab', 'pemetaan')
        ->assertSee(['1.1.02 Bank', 'Diubah oleh peran Bagian Keuangan'])
        ->assertDontSeeHtml('wire:change="saveMapping');
});

it('menampilkan kasus penyusutan dari U-05C dan menjelaskan bila saldo awal belum ada', function () {
    lpAs($this->ws, SimRole::FinanceOfficer);
    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));

    Livewire::actingAs($this->student)->test(JournalIndex::class, ['workspace' => $this->ws])
        ->set('type', 'depreciation')
        ->assertSee(['PSY-2027-01', 'Penetapan penyusutan', rupiah(523750), 'Usulkan semua (1)'])
        ->set('month', '2027-01')
        ->assertSee('PSY-2027-01');

    // Ruang lama tanpa saldo awal: halaman menjelaskan, tidak error.
    inWorkspace($this->ws, fn () => SimJournal::query()->delete());
    $this->actingAs($this->student)->get(route('sim.finance.journals', $this->ws))->assertOk()->assertSee('Saldo awal jurnal belum ada');
    $this->actingAs($this->student)->get(route('sim.finance.ledger', $this->ws))->assertOk()->assertSee('Saldo awal jurnal belum ada');
    $this->actingAs($this->student)->get(route('sim.finance.journal.create', $this->ws))->assertNotFound();
});
