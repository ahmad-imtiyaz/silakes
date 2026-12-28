<?php

use App\Actions\Practicum\CheckInAttendance;
use App\Actions\Practicum\CloseSession;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SimRole;
use App\Livewire\Lecturer\Grading\GradingShow;
use App\Livewire\Lecturer\MonitorIndex;
use App\Livewire\Lecturer\SessionMonitorPage;
use App\Models\PracticumSession;
use App\Models\SessionObservation;
use App\Models\User;
use App\Simulation\SimActivity;
use Livewire\Livewire;

/**
 * Sesi berjalan dua kelompok, kelompok 1 sudah bekerja dan satu anggotanya hadir.
 *
 * @return array{0: PracticumSession, 1: User}
 */
function monitorSession(): array
{
    test()->travelTo(now()->setDate(2027, 2, 15)->setTime(8, 0));
    $session = createPracticumSession(studentCount: 6, groupSize: 3);
    $session->scenario->steps()->create(['position' => 1, 'instruction' => 'Daftarkan pasien lama', 'required_sim_role' => SimRole::FrontDesk]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);
    $session->refresh();

    $first = $session->workspaces()->orderBy('id')->firstOrFail();
    $member = $first->members()->first();
    app(CheckInAttendance::class)->handle($session, $member, $session->attendance_code);
    asSimRole($first, SimRole::FrontDesk, fn () => app(SimActivity::class)->log('patient_registered', 'Pasien baru SIM-000021 didaftarkan', workspace: $first, causer: $member));

    return [$session, $lecturer];
}

it('menampilkan menu Pantau Sesi dan daftar sesi berjalan untuk dosen pengampu', function () {
    [$session, $lecturer] = monitorSession();

    $this->actingAs($lecturer)->get(route('lecturer.home'))
        ->assertOk()->assertSee('Pantau Sesi')->assertSee(route('lecturer.monitor.index'), false);

    Livewire::actingAs($lecturer)->test(MonitorIndex::class)
        ->assertSee('Skenario Uji')
        ->assertSee('Berjalan')
        ->assertSee(route('lecturer.monitor.show', $session), false)
        ->assertSee('1/6');

    $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.monitor.index'))
        ->assertOk()->assertSee('Tidak ada sesi yang sedang berjalan');

    $this->actingAs($lecturer)->get(route('lecturer.sessions.show', $session))
        ->assertOk()->assertSee('Pantau langsung');
});

it('menampilkan progres kelompok, hasil kerja, dan aliran aktivitas yang diperbarui otomatis', function () {
    [$session, $lecturer] = monitorSession();
    $second = $session->workspaces()->orderBy('id')->skip(1)->firstOrFail();

    $page = Livewire::actingAs($lecturer)->test(SessionMonitorPage::class, ['session' => $session])
        ->assertOk()
        ->assertSee('Pantau: Skenario Uji')
        ->assertSee('Waktu tersisa')
        ->assertSee($session->attendance_code)
        ->assertSee('wire:poll.10s', false)
        ->assertSee('Kelompok 1')->assertSee('Kelompok 2')
        ->assertSee('Sedang bekerja')
        ->assertSee('Belum mulai')
        ->assertSee('3 anggota belum hadir')
        ->assertSee('1 / 6')
        ->assertSee('Daftarkan pasien lama')
        ->assertSee('Pasien baru didaftarkan')       // kartu hasil kerja
        ->assertSee('Pasien baru SIM-000021 didaftarkan'); // aliran aktivitas

    // Jeda menghentikan polling.
    $page->call('togglePause')->assertSee('Lanjutkan pembaruan')->assertDontSee('wire:poll.10s', false)
        ->call('togglePause')->assertSee('wire:poll.10s', false);

    // Saringan aliran per kelompok.
    $page->set('feedGroup', (string) $second->id)->assertSee('Belum ada tindakan tercatat di kelompok ini')
        ->set('feedGroup', '')->assertDontSee('Belum ada tindakan tercatat di kelompok ini');

    // 20 menit kemudian kelompok 1 diam.
    $this->travel(20)->minutes();
    Livewire::actingAs($lecturer)->test(SessionMonitorPage::class, ['session' => $session])
        ->assertSee('Diam 15+ menit')->assertSee('Tidak ada tindakan sejak 08:00');
});

it('mencatat observasi lewat layar, menampilkannya di lembar penilaian, dan mencetak daftar hadir', function () {
    [$session, $lecturer] = monitorSession();
    $first = $session->workspaces()->orderBy('id')->firstOrFail();

    Livewire::actingAs($lecturer)->test(SessionMonitorPage::class, ['session' => $session])
        ->call('openObservation', $first->id)
        ->assertSet('obsWorkspace', (string) $first->id)
        ->set('obsNote', 'Kelompok 1 cepat menemukan pasien lama.')
        ->call('saveObservation')
        ->assertHasNoErrors()
        ->call('openObservation')
        ->set('obsNote', '')
        ->call('saveObservation')
        ->assertHasErrors('note')
        ->set('obsNote', 'Jaringan lab lambat 10 menit.')
        ->call('saveObservation')
        ->assertSee('Kelompok 1 cepat menemukan pasien lama.')
        ->assertSee('Jaringan lab lambat 10 menit.')
        ->assertSee('Seluruh kelas');

    expect(SessionObservation::query()->count())->toBe(2);

    // Lembar penilaian kelompok 1 memuat kedua catatan; kelompok 2 hanya catatan seluruh kelas.
    Livewire::actingAs($lecturer)->test(GradingShow::class, ['submission' => $first->submission])
        ->assertSee('Catatan observasi saat sesi')->assertSee('Kelompok 1 cepat menemukan pasien lama.')->assertSee('Jaringan lab lambat 10 menit.');
    $second = $session->workspaces()->orderBy('id')->skip(1)->firstOrFail();
    Livewire::actingAs($lecturer)->test(GradingShow::class, ['submission' => $second->submission])
        ->assertDontSee('Kelompok 1 cepat menemukan pasien lama.')->assertSee('Jaringan lab lambat 10 menit.');

    // Cetak daftar hadir & observasi.
    $member = $first->members()->first();
    $this->actingAs($lecturer)->get(route('lecturer.monitor.print', $session))
        ->assertOk()
        ->assertSee('Daftar Hadir &amp; Catatan Observasi Praktikum', false)
        ->assertSee($member->name)
        ->assertSee('08:00')
        ->assertSee('Tidak hadir')
        ->assertSee('1 dari 6 mahasiswa')
        ->assertSee('Jaringan lab lambat 10 menit.');

    // Hapus catatan sendiri.
    $observation = SessionObservation::query()->where('note', 'like', 'Jaringan%')->firstOrFail();
    Livewire::actingAs($lecturer)->test(SessionMonitorPage::class, ['session' => $session])
        ->call('deleteObservation', $observation->id)
        ->assertDontSee('Jaringan lab lambat 10 menit.');
});

it('menolak dosen lain, mahasiswa, dan laboran', function () {
    [$session] = monitorSession();
    $student = $session->practicumClass->students()->first();

    $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.monitor.show', $session))->assertForbidden();
    $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.monitor.print', $session))->assertForbidden();
    $this->actingAs($student)->get(route('lecturer.monitor.show', $session))->assertForbidden();
    $this->actingAs(User::factory()->laboran()->create())->get(route('lecturer.monitor.index'))->assertForbidden();
});

it('menampilkan kesiapan sebelum sesi dibuka dan rekap tanpa polling setelah ditutup', function () {
    $session = createPracticumSession(studentCount: 3, groupSize: 3);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);

    Livewire::actingAs($lecturer)->test(SessionMonitorPage::class, ['session' => $session->refresh()])
        ->assertSee('Sesi belum dibuka')
        ->assertDontSee('wire:poll.10s', false)
        ->assertDontSee('Waktu tersisa');

    app(StartSession::class)->handle($session->refresh(), $lecturer);
    app(CloseSession::class)->handle($session->refresh(), $lecturer);

    Livewire::actingAs($lecturer)->test(SessionMonitorPage::class, ['session' => $session->refresh()])
        ->assertSee('Sesi sudah ditutup')
        ->assertSee('Sudah mengumpulkan')
        ->assertDontSee('wire:poll.10s', false);
});
