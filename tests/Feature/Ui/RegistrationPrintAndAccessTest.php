<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SimRole;
use App\Livewire\Simulation\Service\Registration;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimVisit;
use Livewire\Livewire;

beforeEach(function () {
    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FrontDesk]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;
    SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => SimRole::Cashier]);
    session(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value]);
});

it('mencetak tiket antrean dan kartu pasien setelah kunjungan didaftarkan', function () {
    $patient = inWorkspace($this->ws, fn () => SimPatient::query()->where('rm_number', 'SIM-000007')->firstOrFail());
    $unitId = inWorkspace($this->ws, fn () => simUnit('POLI-UMUM')->id);

    $page = Livewire::actingAs($this->student)->test(Registration::class, ['workspace' => $this->ws])
        ->call('selectPatient', $patient->id)
        ->assertSee('Kartu pasien')
        ->set('unitId', $unitId)
        ->call('registerVisit')
        ->assertHasNoErrors();

    $visit = inWorkspace($this->ws, fn () => SimVisit::query()->where('sim_patient_id', $patient->id)->latest('id')->firstOrFail());
    $ticket = $visit->queueTickets()->firstOrFail();

    $page->assertSee("Kunjungan {$visit->visit_number} terdaftar")
        ->assertSee('Cetak tiket antrean')
        ->assertSeeHtml(route('sim.print.queue-ticket', [$this->ws, $ticket->id]));

    $this->actingAs($this->student)->get(route('sim.print.queue-ticket', [$this->ws, $ticket->id]))
        ->assertOk()
        ->assertSee('Tiket Antrean')
        ->assertSee($visit->visit_number)
        ->assertSee($patient->name)
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');

    $this->actingAs($this->student)->get(route('sim.print.patient-card', [$this->ws, $patient->id]))
        ->assertOk()
        ->assertSee('Kartu Identitas Berobat')
        ->assertSee('SIM-000007')
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA');
});

it('menolak cetak kartu pasien untuk peran yang bukan petugas pendaftaran', function () {
    $patientId = inWorkspace($this->ws, fn () => simPatient('SIM-000007')->id);

    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::Cashier->value])
        ->get(route('sim.print.patient-card', [$this->ws, $patientId]))->assertForbidden();

    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::Cashier->value])
        ->get(route('sim.registration', $this->ws))->assertForbidden();

    $this->actingAs($this->lecturer)->get(route('sim.print.patient-card', [$this->ws, $patientId]))->assertOk();
});

it('menampilkan pemegang peran dan matriks hak akses', function () {
    $this->actingAs($this->student)->get(route('sim.home', $this->ws))->assertSee('Peran &amp; Hak Akses', false);

    $this->actingAs($this->student)->get(route('sim.access', $this->ws))
        ->assertOk()
        ->assertSee($this->student->name)
        ->assertSee('Petugas Loket')
        ->assertSee('Kasir')
        ->assertSee('Bagian Keuangan')
        ->assertSee('mengubah tarif layanan')
        ->assertSee('melihat isi klinis rekam medis');
});
