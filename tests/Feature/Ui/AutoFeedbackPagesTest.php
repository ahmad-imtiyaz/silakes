<?php

use App\Actions\Grading\SubmitWork;
use App\Actions\Practicum\CloseSession;
use App\Enums\SimRole;
use App\Livewire\Lecturer\Grading\GradingShow;
use App\Livewire\Lecturer\Scenarios\ScenarioShow;
use App\Livewire\Lecturer\Scenarios\ScenarioWizard;
use App\Livewire\Student\Grades;
use App\Livewire\Student\PracticumShow;
use App\Models\PracticumSession;
use App\Models\Unit;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
 * Langkah 21-3 (rancangan 17 bagian A & B): kunci jawaban tersaring di lembar penilaian, kartu umpan balik
 * otomatis di halaman praktikum & Nilai mahasiswa, dan isian umpan balik di wizard skenario.
 */

/** Sesi berjalan dengan skenario U-01 + peran Petugas Loket; kelompok pertama sudah mengumpulkan. */
function feedbackPageSession(): PracticumSession
{
    $session = runningGradableSession(studentCount: 3, groupSize: 3);
    $scenario = $session->scenario;
    $scenario->units()->sync([Unit::query()->firstOrCreate(['code' => 'U-01'], ['name' => 'Administrasi Pelayanan Kesehatan'])->id]);
    $scenario->roleTemplates()->delete();
    $scenario->roleTemplates()->create(['sim_role' => SimRole::FrontDesk]);

    $workspace = $session->workspaces()->with('submission')->firstOrFail();
    app(SubmitWork::class)->handle($workspace->submission, 'Kami mencocokkan identitas pasien lama sebelum mendaftarkan.', $workspace->members()->first());

    return $session->refresh();
}

beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
    $this->session = feedbackPageSession();
    $this->workspace = $this->session->workspaces()->with('submission')->firstOrFail();
    $this->student = $this->workspace->members()->first();
    $this->lecturer = $this->session->practicumClass->lecturer;
});

it('lembar penilaian hanya menampilkan pemeriksaan skenario, sisanya lewat tombol tampilkan semua', function () {
    $page = Livewire::actingAs($this->lecturer)->test(GradingShow::class, ['submission' => $this->workspace->submission])
        ->assertSee('Pasien lama didaftarkan dengan No. RM lama')
        ->assertSee('Jebakan: kepesertaan JKN tidak aktif')
        ->assertDontSee('Satu tempat tidur hanya untuk satu pasien aktif')
        ->assertDontSee('Kode diagnosis latihan SIM-000001')
        ->assertDontSee('Di luar skenario')
        ->assertSee('akan tampil ke kelompok ini sebagai', false)
        ->assertSeeHtml('lainnya)');

    $page->call('toggleAllChecks')
        ->assertSee('Satu tempat tidur hanya untuk satu pasien aktif')
        ->assertSee('Kode diagnosis latihan SIM-000001')
        ->assertSee('Di luar skenario')
        ->assertSee('Sembunyikan pemeriksaan di luar skenario');

    app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);
    Livewire::actingAs($this->lecturer)->test(GradingShow::class, ['submission' => $this->workspace->submission->refresh()])
        ->assertSee('sudah tampil ke kelompok ini sebagai', false);

    $this->session->scenario->update(['show_auto_feedback' => false]);
    Livewire::actingAs($this->lecturer)->test(GradingShow::class, ['submission' => $this->workspace->submission->refresh()])
        ->assertSee('dimatikan', false);
});

it('mahasiswa melihat umpan balik otomatis di halaman praktikum setelah sesi ditutup', function () {
    Livewire::actingAs($this->student)->test(PracticumShow::class, ['session' => $this->session])
        ->assertSee('tampil di halaman ini setelah dosen menutup sesi')
        ->assertDontSee('pemeriksaan dari paket data')
        ->assertDontSee('Pasien lama didaftarkan dengan No. RM lama');

    app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);

    Livewire::actingAs($this->student)->test(PracticumShow::class, ['session' => $this->session->refresh()])
        ->assertSee('Umpan balik otomatis')
        ->assertSee('4 pemeriksaan dari paket data')
        ->assertSee('Pasien lama didaftarkan dengan No. RM lama')
        ->assertSee('Jebakan: pasien ganda')
        ->assertSee('Yang diharapkan')
        ->assertSee('Belum dikerjakan')
        ->assertDontSee('Satu tempat tidur hanya untuk satu pasien aktif')
        ->assertDontSee('tampil di halaman ini setelah dosen menutup sesi');
});

it('halaman Nilai memuat umpan balik otomatis, dan tidak memuatnya bila dosen mematikan', function () {
    app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);

    Livewire::actingAs($this->student)->test(Grades::class)
        ->assertSee('Umpan balik otomatis')
        ->assertSee('Pasien lama didaftarkan dengan No. RM lama');

    $this->session->scenario->update(['show_auto_feedback' => false]);

    Livewire::actingAs($this->student)->test(Grades::class)
        ->assertDontSee('pemeriksaan dari paket data')
        ->assertDontSee('Pasien lama didaftarkan dengan No. RM lama');

    Livewire::actingAs($this->student)->test(PracticumShow::class, ['session' => $this->session->refresh()])
        ->assertDontSee('pemeriksaan dari paket data');
});

it('dosen mematikan umpan balik dari wizard walau skenario sudah dipakai sesi', function () {
    $scenario = $this->session->scenario;
    expect($scenario->isLocked())->toBeTrue();

    Livewire::actingAs($this->lecturer)->withQueryParams(['langkah' => 'rubrik'])->test(ScenarioWizard::class, ['scenario' => $scenario])
        ->assertSee('Umpan balik otomatis ke mahasiswa')
        ->assertSet('showAutoFeedback', true)
        ->set('showAutoFeedback', false)
        ->assertSet('dirty', false);

    expect($scenario->refresh()->show_auto_feedback)->toBeFalse()
        ->and(Activity::query()->where('subject_id', $scenario->id)->where('event', 'scenario_updated')->exists())->toBeTrue();

    Livewire::actingAs($this->lecturer)->test(ScenarioShow::class, ['scenario' => $scenario])
        ->assertSee('Umpan balik otomatis ke mahasiswa:')
        ->assertSee('tidak ditampilkan');
});
