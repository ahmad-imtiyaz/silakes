<?php

use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\RunRestoreTest;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Livewire\Admin\Backups\BackupIndex;
use App\Livewire\Admin\Backups\BackupShow;
use App\Models\Backup;
use App\Models\Simulation\SimPatient;
use App\Models\User;
use App\Models\WorkspaceRestore;
use App\Simulation\SimNumberGenerator;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->head = User::factory()->kepalaLab()->create(['name' => 'Kepala Lab Uji']);
    $this->session = createPracticumSession(studentCount: 3, groupSize: 3);
    $this->lecturer = $this->session->practicumClass->lecturer;
    $this->workspace = app(PrepareSession::class)->handle($this->session, $this->lecturer)->first();
    app(StartSession::class)->handle($this->session->refresh(), $this->lecturer);
    $this->workspace->refresh();
});

it('menampilkan menu dan halaman cadangan, lalu membuat cadangan dari layar', function () {
    $this->actingAs($this->head)->get(route('admin.home'))->assertSee('Cadangan &amp; Pemulihan', false);

    $this->get(route('admin.backups.index'))
        ->assertOk()
        ->assertSee('Uji pemulihan pada ruang uji sebelum data cadangan dipakai untuk memulihkan sesi praktik')
        ->assertSee('Belum ada cadangan')
        ->assertSee('Cadangan otomatis tiap hari');

    Livewire::actingAs($this->head)->test(BackupIndex::class)
        ->call('createBackup')
        ->assertSee('silakes-cadangan-')
        ->assertSee('Belum diuji')
        ->assertDontSee('Belum ada cadangan');

    expect(Backup::query()->count())->toBe(1)
        ->and(Backup::query()->first()->created_by)->toBe($this->head->id);
});

it('menguji pemulihan dari layar, mencetak catatan uji, dan mengunduh berkas', function () {
    $backup = app(CreateBackup::class)->handle($this->head);

    $page = Livewire::actingAs($this->head)->test(BackupShow::class, ['backup' => $backup])
        ->assertSee('Belum diuji')
        ->assertSee('Tombol pulihkan aktif setelah cadangan ini')
        ->set('testNotes', 'Uji sebelum pekan praktikum')
        ->call('runTest')
        ->assertSee('Lulus uji')
        ->assertSee('K-1 · Kecocokan versi basis data')
        ->assertSee('K-6 · Ringkasan data praktik')
        ->assertSee('Catatan: Uji sebelum pekan praktikum')
        ->assertDontSee('Tombol pulihkan aktif setelah cadangan ini');

    $test = $backup->refresh()->latestTest;
    expect($test->passed())->toBeTrue();

    $this->actingAs($this->head)->get(route('admin.backups.test-print', $test))
        ->assertOk()
        ->assertSee('Catatan Uji Pemulihan Cadangan')
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSee('Lulus uji')
        ->assertSee('sim_patients')
        ->assertSee('Kepala Lab Uji');

    $this->get(route('admin.backups.download', $backup))
        ->assertOk()
        ->assertDownload($backup->file_name);
});

it('memulihkan ruang simulasi dari layar setelah lulus uji', function () {
    $backup = app(CreateBackup::class)->handle($this->head);
    app(RunRestoreTest::class)->handle($backup, $this->head);

    inWorkspace($this->workspace, fn () => SimPatient::query()->create([
        'rm_number' => app(SimNumberGenerator::class)->rmNumber($this->workspace),
        'name' => 'Pasien Sesudah Cadangan', 'nik' => '9999444455556666', 'birth_date' => '2001-01-01', 'sex' => 'female',
    ]));

    Livewire::actingAs($this->head)->test(BackupShow::class, ['backup' => $backup->refresh()])
        ->assertSee($this->session->scenario->title)
        ->assertSee('Kelompok 1')
        ->call('openRestore', $this->workspace->id)
        ->assertSee('Arsipkan lalu pulihkan')
        ->call('restore')
        ->assertHasErrors('restoreReason')
        ->set('restoreReason', 'Data kelompok terhapus tidak sengaja')
        ->call('restore')
        ->assertHasNoErrors()
        ->assertSee('Pemulihan dari cadangan ini')
        ->assertSee('Alasan: Data kelompok terhapus tidak sengaja');

    expect(WorkspaceRestore::query()->count())->toBe(1)
        ->and(inWorkspace($this->workspace, fn () => SimPatient::query()->where('name', 'Pasien Sesudah Cadangan')->exists()))->toBeFalse();

    $this->actingAs($this->head)->get(route('admin.backups.index'))
        ->assertSee('Riwayat pemulihan sesi praktik')
        ->assertSee('Dari '.$backup->file_name);
});

it('menghapus cadangan dan mendaftarkan berkas yang disalin ke folder', function () {
    $backup = app(CreateBackup::class)->handle($this->head);

    Livewire::actingAs($this->head)->test(BackupShow::class, ['backup' => $backup])
        ->call('delete')
        ->assertRedirect(route('admin.backups.index'));
    expect(Backup::query()->count())->toBe(0);

    // Berkas dari server lama yang disalin ke folder cadangan muncul di daftar.
    $other = app(CreateBackup::class)->handle($this->head);
    Storage::disk('local')->copy($other->path, 'backups/dari-server-lama.zip');
    Livewire::actingAs($this->head)->test(BackupIndex::class)->assertSee('dari-server-lama.zip');
});

it('hanya Kepala Lab yang bisa membuka cadangan', function () {
    $backup = app(CreateBackup::class)->handle($this->head);
    $test = app(RunRestoreTest::class)->handle($backup, $this->head);

    foreach ([$this->lecturer, User::factory()->laboran()->create(), $this->session->practicumClass->students()->first()] as $user) {
        $this->actingAs($user)->get(route('admin.backups.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.backups.show', $backup))->assertForbidden();
        $this->actingAs($user)->get(route('admin.backups.download', $backup))->assertForbidden();
        $this->actingAs($user)->get(route('admin.backups.test-print', $test))->assertForbidden();
    }
});
