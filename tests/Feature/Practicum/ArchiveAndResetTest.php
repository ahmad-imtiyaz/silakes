<?php

use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPatient;
use App\Models\User;
use App\Simulation\SimNumberGenerator;
use App\Simulation\SimTables;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake(ArchiveAndResetWorkspace::DISK);

    $this->session = createPracticumSession(studentCount: 6, groupSize: 3);
    $this->lecturer = $this->session->practicumClass->lecturer;
    [$this->workspace, $this->other] = app(PrepareSession::class)->handle($this->session, $this->lecturer)->all();
    app(StartSession::class)->handle($this->session->refresh(), $this->lecturer);

    // Mahasiswa mengerjakan sesuatu: menambah pasien baru dan mengubah pasien bawaan.
    inWorkspace($this->workspace, function () {
        SimPatient::query()->create([
            'rm_number' => app(SimNumberGenerator::class)->rmNumber($this->workspace),
            'name' => 'Pasien Latihan', 'nik' => '9999111122223333', 'birth_date' => '2000-01-01', 'sex' => 'male',
        ]);
        SimPatient::query()->where('rm_number', 'SIM-000001')->update(['phone' => '080011112222']);
    });
});

it('menyimpan arsip lalu memulihkan data awal sesi (uji penerimaan lintas unit)', function () {
    $archive = app(ArchiveAndResetWorkspace::class)->handle($this->workspace, $this->lecturer, 'Kelompok salah memilih pasien');

    // Arsip berisi hasil kerja sebelum reset.
    Storage::disk('local')->assertExists($archive->snapshot_path);
    $snapshot = json_decode(Storage::disk('local')->get($archive->snapshot_path), true);
    expect($snapshot['label'])->toBe('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->and(collect($snapshot['tables']['sim_patients'])->pluck('name'))->toContain('Pasien Latihan')
        ->and($archive->reset_number)->toBe(1)
        ->and($archive->reason)->toBe('Kelompok salah memilih pasien');

    // Data kembali seperti awal sesi.
    inWorkspace($this->workspace, function () {
        expect(SimPatient::query()->count())->toBe(20)
            ->and(SimPatient::query()->where('name', 'Pasien Latihan')->exists())->toBeFalse()
            ->and(SimPatient::query()->where('rm_number', 'SIM-000001')->value('phone'))->not->toBe('080011112222');
    });

    // Penomoran ikut kembali: pasien baru berikutnya lagi-lagi SIM-000021.
    expect(app(SimNumberGenerator::class)->rmNumber($this->workspace->refresh()))->toBe('SIM-000021')
        ->and($this->workspace->reset_count)->toBe(1);
});

it('tidak menyentuh workspace kelompok lain', function () {
    inWorkspace($this->other, fn () => SimPatient::query()->where('rm_number', 'SIM-000002')->update(['phone' => '080099990000']));

    app(ArchiveAndResetWorkspace::class)->handle($this->workspace, $this->lecturer, 'Ulangi');

    inWorkspace($this->other, function () {
        expect(SimPatient::query()->where('rm_number', 'SIM-000002')->value('phone'))->toBe('080099990000');
    });
});

it('mencatat siapa, kapan, dan alasan reset', function () {
    app(ArchiveAndResetWorkspace::class)->handle($this->workspace, $this->lecturer, 'Ulangi dari awal');

    $log = Activity::query()->where('log_name', 'sim')->where('event', 'workspace_reset')->sole();

    expect($log->causer_id)->toBe($this->lecturer->id)
        ->and($log->properties['reason'])->toBe('Ulangi dari awal')
        ->and($log->properties['sim_workspace_id'])->toBe($this->workspace->id);
});

it('hanya boleh dilakukan dosen pengampu, dengan alasan, sebelum dinilai', function () {
    $member = $this->workspace->members()->first();

    expect(fn () => app(ArchiveAndResetWorkspace::class)->handle($this->workspace, $member, 'Saya ingin ulang'))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(ArchiveAndResetWorkspace::class)->handle($this->workspace, User::factory()->dosen()->create(), 'x'))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(ArchiveAndResetWorkspace::class)->handle($this->workspace, $this->lecturer, '   '))
        ->toThrow(BusinessRuleException::class, 'Alasan reset wajib diisi');

    $this->workspace->submission->update(['status' => SubmissionStatus::Graded]);

    expect(fn () => app(ArchiveAndResetWorkspace::class)->handle($this->workspace->refresh(), $this->lecturer, 'Ulangi'))
        ->toThrow(BusinessRuleException::class, 'sudah dinilai');

    Storage::disk('local')->assertDirectoryEmpty('/');
});

it('mencakup semua tabel sim_* di daftar arsip & reset', function () {
    $simTables = collect(Schema::getTableListing())
        ->map(fn (string $table) => str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table)
        ->filter(fn (string $table) => str_starts_with($table, 'sim_'))
        ->reject(fn (string $table) => in_array($table, SimTables::EXCLUDED, true))
        ->sort()->values()->all();

    expect(collect(SimTables::inDependencyOrder())->sort()->values()->all())->toBe($simTables);
});
