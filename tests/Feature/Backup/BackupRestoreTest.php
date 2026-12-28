<?php

use App\Actions\Backup\CreateBackup;
use App\Actions\Backup\DeleteBackup;
use App\Actions\Backup\RestoreWorkspaceFromBackup;
use App\Actions\Backup\RunRestoreTest;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Backup\BackupArchive;
use App\Backup\BackupFormat;
use App\Backup\BackupRegistry;
use App\Enums\BackupKind;
use App\Enums\BackupStatus;
use App\Enums\RestoreTestStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\WorkSummary;
use App\Models\Backup;
use App\Models\Simulation\SimPatient;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Models\WorkspaceRestore;
use App\Simulation\SimActivity;
use App\Simulation\SimNumberGenerator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->travelTo(now()->setTime(9, 0));

    $this->head = User::factory()->kepalaLab()->create();
    $this->session = createPracticumSession(studentCount: 6, groupSize: 3);
    $this->lecturer = $this->session->practicumClass->lecturer;
    [$this->workspace, $this->other] = app(PrepareSession::class)->handle($this->session, $this->lecturer)->all();
    app(StartSession::class)->handle($this->session->refresh(), $this->lecturer);
    $this->workspace->refresh();

    inWorkspace($this->workspace, function () {
        SimPatient::query()->create([
            'rm_number' => app(SimNumberGenerator::class)->rmNumber($this->workspace),
            'name' => 'Pasien Sebelum Cadangan', 'nik' => '9999111122223333', 'birth_date' => '2000-01-01', 'sex' => 'male',
        ]);
        app(SimActivity::class)->log('patient_registered', 'Pasien baru didaftarkan (sebelum cadangan)', workspace: $this->workspace, causer: $this->lecturer);
    });

    Storage::disk('local')->put('inventory-documents/ba-01.pdf', '%PDF-1.4 dokumen fiktif');
    Storage::disk('public')->put('inventory/foto-01.jpg', 'gambar fiktif');
});

function backupPatients(SimWorkspace $workspace): array
{
    return inWorkspace($workspace, fn () => SimPatient::query()->orderBy('id')->pluck('name')->all());
}

it('cadangan dapat dipulihkan pada ruang uji (uji penerimaan lintas unit)', function () {
    $backup = app(CreateBackup::class)->handle($this->head);

    expect($backup->status)->toBe(BackupStatus::Completed)
        ->and($backup->kind)->toBe(BackupKind::Manual)
        ->and($backup->files_count)->toBe(2)
        ->and($backup->summary()['sim_workspaces'])->toBe(2)
        ->and($backup->summary()['sim_patients'])->toBe(41)
        ->and(collect($backup->workspaces())->pluck('id')->all())->toBe([$this->workspace->id, $this->other->id]);
    Storage::disk('local')->assertExists($backup->path);

    // Isi berkas: label simulasi, manifest, satu JSONL per tabel, dan dokumen.
    $archive = BackupArchive::open($backup->absolutePath());
    expect($archive->manifest()['label'])->toBe(BackupFormat::LABEL)
        ->and($archive->has('LABEL.txt'))->toBeTrue()
        ->and($archive->has('database/sim_patients.jsonl'))->toBeTrue()
        ->and($archive->has('files/local/inventory-documents/ba-01.pdf'))->toBeTrue()
        ->and($archive->has('files/public/inventory/foto-01.jpg'))->toBeTrue()
        ->and($archive->tables())->not->toHaveKeys(['sessions', 'cache', 'migrations', 'backups'])
        ->and(collect($archive->rows('sim_patients'))->pluck('name'))->toContain('Pasien Sebelum Cadangan');
    $archive->close();

    $test = app(RunRestoreTest::class)->handle($backup, $this->head, 'Uji rutin akhir pekan');

    expect($test->status)->toBe(RestoreTestStatus::Passed)
        ->and(array_keys($test->checks))->toBe(['K-1', 'K-2', 'K-3', 'K-4', 'K-5', 'K-6'])
        ->and(collect($test->checks)->every(fn (array $check) => $check['passed']))->toBeTrue()
        ->and($test->tables['sim_patients'])->toMatchArray(['expected' => 41, 'restored' => 41])
        ->and($test->notes)->toBe('Uji rutin akhir pekan')
        ->and($backup->refresh()->passedLatestTest())->toBeTrue();

    // Ruang uji dibersihkan, basis data aplikasi tidak tersentuh.
    expect(Storage::disk('local')->allFiles(BackupFormat::TEST_DIRECTORY))->toBe([])
        ->and(backupPatients($this->workspace))->toContain('Pasien Sebelum Cadangan');
});

it('uji pemulihan gagal bila isi cadangan berubah, dan cadangan itu tidak bisa dipakai', function () {
    $backup = app(CreateBackup::class)->handle($this->head);

    $zip = new ZipArchive;
    $zip->open($backup->absolutePath());
    $lines = explode("\n", trim((string) $zip->getFromName('database/sim_patients.jsonl')));
    array_pop($lines);
    $zip->addFromString('database/sim_patients.jsonl', implode("\n", $lines)."\n");
    $zip->deleteName('files/public/inventory/foto-01.jpg');
    $zip->close();

    $test = app(RunRestoreTest::class)->handle($backup, $this->head);

    expect($test->status)->toBe(RestoreTestStatus::Failed)
        ->and($test->checks['K-1']['passed'])->toBeTrue()
        ->and($test->checks['K-2']['passed'])->toBeFalse()
        ->and($test->checks['K-2']['items'])->toBe(['sim_patients'])
        ->and($test->checks['K-3']['passed'])->toBeFalse()
        ->and($test->checks['K-5']['items'])->toBe(['public/inventory/foto-01.jpg']);

    expect(fn () => app(RestoreWorkspaceFromBackup::class)->handle($backup->refresh(), $this->workspace, $this->head, 'Coba pulihkan'))
        ->toThrow(BusinessRuleException::class, 'belum lulus uji pemulihan');
});

it('memulihkan ruang simulasi sesi praktik dari cadangan yang lulus uji, dengan arsip lebih dulu', function () {
    $seededAt = $this->workspace->seeded_at;
    $backup = app(CreateBackup::class)->handle($this->head);
    app(RunRestoreTest::class)->handle($backup, $this->head);

    // Sesudah cadangan dibuat, data ruang berubah (mis. salah hapus).
    $this->travelTo(now()->addMinutes(5));
    inWorkspace($this->workspace, function () {
        SimPatient::query()->where('name', 'Pasien Sebelum Cadangan')->delete();
        SimPatient::query()->create([
            'rm_number' => app(SimNumberGenerator::class)->rmNumber($this->workspace),
            'name' => 'Pasien Sesudah Cadangan', 'nik' => '9999444455556666', 'birth_date' => '2001-01-01', 'sex' => 'female',
        ]);
        app(SimActivity::class)->log('patient_registered', 'Pasien baru didaftarkan (sesudah cadangan)', workspace: $this->workspace, causer: $this->lecturer);
    });
    inWorkspace($this->other, fn () => SimPatient::query()->where('rm_number', 'SIM-000002')->update(['phone' => '080099990000']));

    $this->travelTo(now()->addMinutes(5));
    $restore = app(RestoreWorkspaceFromBackup::class)->handle($backup, $this->workspace, $this->head, 'Data kelompok terhapus tidak sengaja');
    $this->workspace->refresh();

    // Data kembali seperti saat dicadangkan; ruang lain tidak tersentuh.
    expect(backupPatients($this->workspace))->toContain('Pasien Sebelum Cadangan')->not->toContain('Pasien Sesudah Cadangan')
        ->and(inWorkspace($this->other, fn () => SimPatient::query()->where('rm_number', 'SIM-000002')->value('phone')))->toBe('080099990000')
        ->and(app(SimNumberGenerator::class)->rmNumber($this->workspace))->toBe('SIM-000022')
        ->and($this->workspace->seeded_at->equalTo($seededAt))->toBeTrue()
        ->and($this->workspace->reset_count)->toBe(1);

    // Arsip data sebelum dipulihkan tersimpan lebih dulu.
    $archive = $restore->archive;
    expect($archive->reason)->toStartWith('Sebelum dipulihkan dari cadangan '.$backup->file_name)
        ->and($archive->snapshot_path)->toContain('pulih-01');
    $snapshot = json_decode(Storage::disk('local')->get($archive->snapshot_path), true);
    expect(collect($snapshot['tables']['sim_patients'])->pluck('name'))->toContain('Pasien Sesudah Cadangan');

    // Riwayat & jejak.
    expect($restore)->toBeInstanceOf(WorkspaceRestore::class)
        ->and($restore->rows_restored)->toBeGreaterThan(100)
        ->and($restore->restore_test_id)->toBe($backup->latestTest->id)
        ->and(Activity::query()->where('event', 'workspace_restored')->where('properties->sim_workspace_id', $this->workspace->id)->exists())->toBeTrue();

    // Tindakan sesudah cadangan dibuat tidak lagi dihitung sebagai percobaan berjalan.
    $descriptions = (new WorkSummary($this->workspace))->currentAttempt()->pluck('description')->all();
    expect($descriptions)->toContain('Pasien baru didaftarkan (sebelum cadangan)')
        ->not->toContain('Pasien baru didaftarkan (sesudah cadangan)')
        ->not->toContain('Data ruang dipulihkan dari cadangan '.$backup->file_name);
});

it('menolak pemulihan yang tidak sah', function () {
    $backup = app(CreateBackup::class)->handle($this->head);
    app(RunRestoreTest::class)->handle($backup, $this->head);

    expect(fn () => app(CreateBackup::class)->handle($this->lecturer))->toThrow(AuthorizationException::class)
        ->and(fn () => app(RestoreWorkspaceFromBackup::class)->handle($backup, $this->workspace, $this->lecturer, 'Alasan'))->toThrow(AuthorizationException::class)
        ->and(fn () => app(RestoreWorkspaceFromBackup::class)->handle($backup, $this->workspace, $this->head, '  '))->toThrow(BusinessRuleException::class, 'Alasan pemulihan wajib diisi');

    // Ruang yang dibuat sesudah cadangan tidak ada di cadangan.
    $later = createPracticumSession(studentCount: 3, groupSize: 3);
    $laterWorkspace = app(PrepareSession::class)->handle($later, $later->practicumClass->lecturer)->first();
    expect(fn () => app(RestoreWorkspaceFromBackup::class)->handle($backup, $laterWorkspace, $this->head, 'Alasan'))
        ->toThrow(BusinessRuleException::class, 'tidak ada di cadangan');

    // Hasil yang sudah dinilai tidak boleh diganti.
    $this->workspace->submission()->updateOrCreate([], ['status' => SubmissionStatus::Graded]);
    expect(fn () => app(RestoreWorkspaceFromBackup::class)->handle($backup, $this->workspace->refresh(), $this->head, 'Alasan'))
        ->toThrow(BusinessRuleException::class, 'sudah dinilai');
});

it('perintah terminal membuat, menguji, menampilkan isi cadangan, dan menyimpan 14 cadangan terjadwal', function () {
    // 14 cadangan terjadwal lama.
    foreach (range(1, 14) as $day) {
        $name = sprintf('silakes-cadangan-202612%02d-010000.zip', $day);
        Storage::disk('local')->put('backups/'.$name, 'lama');
        Backup::query()->create(['file_name' => $name, 'path' => 'backups/'.$name, 'kind' => BackupKind::Scheduled, 'status' => BackupStatus::Completed])
            ->forceFill(['created_at' => now()->subDays(20 - $day)])->save();
    }

    $this->artisan('silakes:backup --scheduled')->expectsOutputToContain('Cadangan dibuat')->assertSuccessful();

    expect(Backup::query()->where('kind', BackupKind::Scheduled)->count())->toBe(14)
        ->and(Backup::query()->where('file_name', 'silakes-cadangan-20261201-010000.zip')->exists())->toBeFalse();
    Storage::disk('local')->assertMissing('backups/silakes-cadangan-20261201-010000.zip');

    $latest = Backup::query()->latest('id')->first();
    $this->artisan('silakes:backup:test')->expectsOutputToContain('Lulus uji pemulihan')->assertSuccessful();
    expect($latest->latestTest->passed())->toBeTrue()
        ->and($latest->latestTest->tested_by)->toBeNull();

    // Tanpa --force hanya menampilkan isi; data tidak berubah.
    $this->artisan('silakes:restore', ['file' => $latest->file_name])
        ->expectsOutputToContain('Belum ada yang diubah')
        ->assertSuccessful();
    expect(backupPatients($this->workspace))->toContain('Pasien Sebelum Cadangan');

    // Berkas yang disalin manual ke folder cadangan ikut terdaftar.
    Storage::disk('local')->copy($latest->path, 'backups/salinan-dari-server-lama.zip');
    expect(app(BackupRegistry::class)->sync())->toBe(1)
        ->and(Backup::query()->where('file_name', 'salinan-dari-server-lama.zip')->value('rows_count'))->toBe($latest->rows_count);

    // Dijadwalkan harian pukul 01.00.
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'silakes:backup --scheduled'));
    expect($event?->expression)->toBe('0 1 * * *');

    app(DeleteBackup::class)->handle($latest, $this->head);
    Storage::disk('local')->assertMissing($latest->path);
});
