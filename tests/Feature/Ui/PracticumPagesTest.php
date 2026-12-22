<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Enums\VisitStatus;
use App\Livewire\Lecturer\SessionShow;
use App\Livewire\Simulation\Service\Inpatient;
use App\Livewire\Simulation\Service\Queue;
use App\Livewire\Simulation\Service\Registration;
use App\Livewire\Simulation\Service\VisitShow;
use App\Livewire\Student\PracticumShow;
use App\Models\PracticumSession;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\User;
use Livewire\Livewire;

/**
 * Sesi berjalan dengan satu kelompok; mahasiswa pertama bertugas sebagai petugas loket.
 *
 * @return array{0: PracticumSession, 1: SimWorkspace, 2: User}
 */
function runningSession(array $roles = [SimRole::FrontDesk, SimRole::CareProvider, SimRole::Admission]): array
{
    $session = createPracticumSession(studentCount: 3, groupSize: 3, roles: $roles);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $workspace = $session->workspaces()->firstOrFail();
    $student = $workspace->members()->first(fn (User $m) => in_array(SimRole::FrontDesk, $workspace->rolesFor($m), true));

    return [$session->refresh(), $workspace, $student];
}

it('dosen menyiapkan lalu membuka sesi dari halaman sesi', function () {
    $session = createPracticumSession(studentCount: 3, groupSize: 3);
    $lecturer = $session->practicumClass->lecturer;

    Livewire::actingAs($lecturer)->test(SessionShow::class, ['session' => $session])
        ->assertSee('Siapkan sesi')
        ->call('prepare')
        ->assertSee('Buka sesi')
        ->call('start')
        ->assertSee('Kode presensi');

    expect($session->refresh()->status)->toBe(SessionStatus::Running)
        ->and($session->attendance_code)->toHaveLength(6);
});

it('dosen lain tidak bisa membuka halaman kelola sesi', function () {
    $session = createPracticumSession(studentCount: 3);

    $this->actingAs(User::factory()->dosen()->create())
        ->get(route('lecturer.sessions.show', $session))
        ->assertForbidden();
});

it('mahasiswa mengisi presensi lalu melihat tombol masuk ruang simulasi', function () {
    [$session, $workspace, $student] = runningSession();

    Livewire::actingAs($student)->test(PracticumShow::class, ['session' => $session])
        ->set('code', 'salah1')
        ->call('checkIn')
        ->assertHasErrors('code')
        ->set('code', strtolower($session->attendance_code))
        ->call('checkIn')
        ->assertHasNoErrors()
        ->assertSee('Sudah hadir')
        ->assertSee('Masuk ruang simulasi');

    $this->actingAs($student)->get(route('sim.home', $workspace))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSee('RSU Sehat Bersama');
});

it('menolak mahasiswa dari kelompok lain masuk ruang simulasi', function () {
    [, $workspace] = runningSession();

    $this->actingAs(User::factory()->mahasiswa()->create())
        ->get(route('sim.home', $workspace))
        ->assertForbidden();
});

it('menu simulasi mengikuti peran: petugas loket tidak melihat menu rawat inap', function () {
    [, $workspace, $student] = runningSession();

    $this->actingAs($student)->withSession(['sim_role.'.$workspace->id => SimRole::FrontDesk->value])
        ->get(route('sim.home', $workspace))
        ->assertSee('Pendaftaran')
        ->assertDontSee('Rawat Inap');
});

it('petugas loket mendaftarkan pasien lama tanpa nomor RM baru, lalu pasien dilayani', function () {
    [, $workspace, $student] = runningSession();
    session(['sim_role.'.$workspace->id => SimRole::FrontDesk->value]);

    $patient = inWorkspace($workspace, fn () => SimPatient::query()->where('rm_number', 'SIM-000007')->firstOrFail());
    $patientCount = inWorkspace($workspace, fn () => SimPatient::query()->count());

    $page = Livewire::actingAs($student)->test(Registration::class, ['workspace' => $workspace])
        ->set('search', 'SIM-000007')
        ->assertSee($patient->name)
        ->call('selectPatient', $patient->id);

    $unitId = inWorkspace($workspace, fn () => simUnit('POLI-UMUM')->id);
    $page->set('unitId', $unitId)->call('registerVisit')->assertHasNoErrors();

    $visit = inWorkspace($workspace, fn () => SimVisit::query()->where('sim_patient_id', $patient->id)->latest('id')->firstOrFail());
    expect($visit->visit_number)->toStartWith('KJ-')
        ->and($visit->status)->toBe(VisitStatus::Waiting)
        ->and(inWorkspace($workspace, fn () => SimPatient::query()->count()))->toBe($patientCount);

    $ticketId = $visit->queueTickets()->value('id');

    Livewire::actingAs($student)->test(Queue::class, ['workspace' => $workspace])
        ->set('unitId', $unitId)
        ->assertSee($patient->name)
        ->assertSeeHtml('wire:click="callTicket('.$ticketId.')"')
        ->call('callTicket', $ticketId)
        ->assertSeeHtml('wire:click="skipTicket('.$ticketId.')"')
        ->call('startService', $visit->id)
        ->assertRedirect(route('sim.visit', [$workspace, $visit->id]));

    expect($visit->refresh()->status)->toBe(VisitStatus::InService);

    Livewire::actingAs($student)->test(VisitShow::class, ['workspace' => $workspace, 'visit' => $visit->id])
        ->assertSee($visit->visit_number)
        ->assertSee('Rp25.000');
});

it('menolak NIK yang tidak fiktif saat membuat pasien baru', function () {
    [, $workspace, $student] = runningSession();
    session(['sim_role.'.$workspace->id => SimRole::FrontDesk->value]);

    Livewire::actingAs($student)->test(Registration::class, ['workspace' => $workspace])
        ->set('form.name', 'Pasien Coba')
        ->set('form.birth_date', '1990-01-01')
        ->set('form.sex', 'female')
        ->set('form.nik', '3374010101900001')
        ->call('savePatient')
        ->assertHasErrors(['form.nik' => 'starts_with']);
});

it('peran tanpa hak admisi tidak bisa memakai tempat tidur dari layar rawat inap', function () {
    [, $workspace, $student] = runningSession(roles: [SimRole::FrontDesk]);
    session(['sim_role.'.$workspace->id => SimRole::FrontDesk->value]);

    $bed = inWorkspace($workspace, fn () => SimBed::query()->where('status', 'available')->firstOrFail());
    $patient = inWorkspace($workspace, fn () => SimPatient::query()->firstOrFail());

    Livewire::actingAs($student)->test(Inpatient::class, ['workspace' => $workspace])
        ->assertDontSee('Admisi pasien')
        ->call('chooseDirectPatient', $patient->id)
        ->set('bedId', $bed->id)
        ->call('admit');

    expect($bed->refresh()->status->value)->toBe('available');
});

it('dosen pengampu memantau ruang simulasi dalam mode baca dengan semua menu', function () {
    [$session, $workspace] = runningSession();

    $this->actingAs($session->practicumClass->lecturer)
        ->get(route('sim.home', $workspace))
        ->assertOk()
        ->assertSee('mode baca')
        ->assertSee('Pendaftaran')
        ->assertSee('Rawat Inap');

    $this->actingAs($session->practicumClass->lecturer)
        ->get(route('sim.registration', $workspace))
        ->assertOk()
        ->assertDontSee('Daftarkan pasien baru');
});
