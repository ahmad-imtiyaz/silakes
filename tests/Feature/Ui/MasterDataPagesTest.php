<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SimRole;
use App\Livewire\Simulation\MasterData\MasterDataIndex;
use App\Models\SimRoleAssignment;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FrontDesk]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;
    SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => SimRole::FinanceOfficer]);
    session(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value]);
});

it('menampilkan data induk untuk semua peran, tanpa tombol ubah tarif bagi petugas loket', function () {
    $this->actingAs($this->student)->get(route('sim.home', $this->ws))->assertOk()->assertSee('Data Induk &amp; Tarif', false);

    $this->actingAs($this->student)->get(route('sim.master', $this->ws))
        ->assertOk()->assertSee('Poli Umum')->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');

    foreach (['bangsal' => 'Melati', 'pegawai' => 'PGW-001', 'penjamin' => 'JKN', 'kode' => 'Kode latihan'] as $tab => $text) {
        $this->actingAs($this->student)->get(route('sim.master', ['workspace' => $this->ws, 'tab' => $tab]))->assertOk()->assertSee($text);
    }

    $this->actingAs($this->student)->get(route('sim.master', ['workspace' => $this->ws, 'tab' => 'tarif']))
        ->assertOk()->assertSee('Konsultasi dokter umum')->assertSee('Rp75.000')->assertSee('Bagian Keuangan')->assertDontSee('Ubah tarif');
});

it('membuka tab tarif untuk Bagian Keuangan dan menyimpan tarif baru', function () {
    session(['sim_role.'.$this->ws->id => SimRole::FinanceOfficer->value]);
    $type = inWorkspace($this->ws, fn () => simServiceType('KONS-UMUM'));

    Livewire::actingAs($this->student)->test(MasterDataIndex::class, ['workspace' => $this->ws])
        ->assertSet('tab', 'tarif')
        ->assertSee('Ubah tarif')
        ->call('openTariff', $type->id)
        ->set('amount', '')
        ->call('saveTariff')
        ->assertHasErrors(['amount' => 'Isi tarif baru.'])
        ->set('amount', '90.000')
        ->set('validFrom', '2027-02-16')
        ->set('reason', 'Penyesuaian tarif tahun anggaran')
        ->call('saveTariff')
        ->assertHasNoErrors()
        ->assertSee('Mulai 16 Feb 2027: Rp90.000');
});

it('menampilkan data induk dalam mode baca untuk dosen pengampu', function () {
    $this->actingAs($this->lecturer)->get(route('sim.master', ['workspace' => $this->ws, 'tab' => 'tarif']))
        ->assertOk()->assertSee('Konsultasi dokter umum')->assertDontSee('Ubah tarif');
});
