<?php

use App\Actions\Practicum\CheckInAttendance;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Practicum\SyncMemberSimRoles;
use App\Enums\ScenarioMode;
use App\Enums\SessionStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimRecordFile;
use App\Models\Simulation\SimTariff;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\SimGate;
use App\Simulation\WorkspaceEntry;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

function lecturerOf($session): User
{
    return $session->practicumClass->lecturer;
}

describe('menyiapkan sesi', function () {
    it('membuat satu workspace per kelompok dan mengisinya dari paket data', function () {
        $session = createPracticumSession(studentCount: 6, groupSize: 3);

        $workspaces = app(PrepareSession::class)->handle($session, lecturerOf($session));

        expect($workspaces)->toHaveCount(2)
            ->and($session->refresh()->status)->toBe(SessionStatus::Ready);

        foreach ($workspaces as $workspace) {
            expect($workspace->owner_type)->toBe('group')
                ->and($workspace->seeded_at)->not->toBeNull()
                ->and(SimPatient::query()->forWorkspace($workspace)->count())->toBe(20)
                ->and(SimRecordFile::query()->forWorkspace($workspace)->count())->toBe(20)
                ->and(SimBed::query()->forWorkspace($workspace)->count())->toBe(10)
                ->and(SimTariff::query()->forWorkspace($workspace)->count())->toBe(13)
                ->and($workspace->submission->status)->toBe(SubmissionStatus::InProgress);
        }
    });

    it('membuat satu workspace per mahasiswa pada mode individu, dengan semua peran skenario', function () {
        $session = createPracticumSession(mode: ScenarioMode::Individual, studentCount: 3);

        $workspaces = app(PrepareSession::class)->handle($session, lecturerOf($session));

        expect($workspaces)->toHaveCount(3);

        $workspace = $workspaces->first();
        expect($workspace->owner_type)->toBe('user')
            ->and($workspace->rolesFor($workspace->owner))->toBe([SimRole::FrontDesk, SimRole::Cashier, SimRole::MedicalRecords]);
    });

    it('membagi peran sehingga setiap anggota dan setiap peran terisi', function () {
        // 4 anggota, 3 peran: ada anggota yang memegang peran ganda.
        $session = createPracticumSession(studentCount: 4, groupSize: 4);

        $workspace = app(PrepareSession::class)->handle($session, lecturerOf($session))->first();

        foreach ($workspace->members() as $member) {
            expect($workspace->rolesFor($member))->not->toBeEmpty();
        }

        expect($workspace->roleAssignments->pluck('sim_role')->unique()->count())->toBe(3);
    });

    it('hanya bisa dilakukan dosen pengampu, satu kali', function () {
        $session = createPracticumSession();

        expect(fn () => app(PrepareSession::class)->handle($session, User::factory()->dosen()->create()))
            ->toThrow(AuthorizationException::class);

        app(PrepareSession::class)->handle($session, lecturerOf($session));

        expect(fn () => app(PrepareSession::class)->handle($session->refresh(), lecturerOf($session)))
            ->toThrow(BusinessRuleException::class, 'sudah disiapkan');
    });

    it('menolak skenario tanpa paket data', function () {
        $session = createPracticumSession();
        $session->scenario->update(['sim_dataset_id' => null]);

        expect(fn () => app(PrepareSession::class)->handle($session->refresh(), lecturerOf($session)))
            ->toThrow(BusinessRuleException::class, 'paket data');
    });
});

describe('membuka sesi dan presensi', function () {
    beforeEach(function () {
        $this->session = createPracticumSession();
        app(PrepareSession::class)->handle($this->session, lecturerOf($this->session));
        $this->student = $this->session->practicumClass->students->first();
    });

    it('menerbitkan kode presensi 6 karakter saat sesi dibuka', function () {
        expect(fn () => app(CheckInAttendance::class)->handle($this->session->refresh(), $this->student, 'ABCDEF'))
            ->toThrow(BusinessRuleException::class, 'belum dibuka');

        app(StartSession::class)->handle($this->session->refresh(), lecturerOf($this->session));

        expect($this->session->status)->toBe(SessionStatus::Running)
            ->and($this->session->attendance_code)->toMatch('/^[A-HJ-NP-Z2-9]{6}$/');
    });

    it('mencatat presensi dengan kode yang benar (tidak peka huruf besar/kecil), sekali saja', function () {
        app(StartSession::class)->handle($this->session->refresh(), lecturerOf($this->session));
        $code = strtolower($this->session->attendance_code);

        $first = app(CheckInAttendance::class)->handle($this->session, $this->student, " {$code} ");
        $second = app(CheckInAttendance::class)->handle($this->session, $this->student, $code);

        expect($second->is($first))->toBeTrue()
            ->and($this->session->attendances()->count())->toBe(1);
    });

    it('menolak kode salah, mahasiswa kelas lain, dan percobaan berulang', function () {
        app(StartSession::class)->handle($this->session->refresh(), lecturerOf($this->session));

        expect(fn () => app(CheckInAttendance::class)->handle($this->session, User::factory()->mahasiswa()->create(), $this->session->attendance_code))
            ->toThrow(BusinessRuleException::class, 'tidak terdaftar');

        foreach (range(1, 5) as $ignored) {
            expect(fn () => app(CheckInAttendance::class)->handle($this->session, $this->student, 'SALAH1'))
                ->toThrow(BusinessRuleException::class, 'Kode presensi salah');
        }

        expect(fn () => app(CheckInAttendance::class)->handle($this->session, $this->student, $this->session->attendance_code))
            ->toThrow(BusinessRuleException::class, 'Terlalu banyak percobaan');
    });
});

describe('masuk workspace', function () {
    beforeEach(function () {
        $this->session = createPracticumSession(studentCount: 3, groupSize: 3);
        $this->workspace = app(PrepareSession::class)->handle($this->session, lecturerOf($this->session))->first();
        $this->member = $this->workspace->members()->first();
        $this->entry = app(WorkspaceEntry::class);
        $this->current = app(CurrentWorkspace::class);
    });

    it('hanya membolehkan anggota bekerja saat sesi berjalan', function () {
        $this->entry->enter($this->member, $this->workspace);
        // Sesi belum dibuka: mode baca, menu perannya tampil tetapi tindakan ditolak.
        expect($this->current->isReadOnly())->toBeTrue()
            ->and(app(SimGate::class)->allows(SimAbility::RegisterPatient))->toBeFalse()
            ->and(app(SimGate::class)->canView(SimAbility::RegisterPatient))->toBe($this->current->role()?->can(SimAbility::RegisterPatient) ?? false);

        app(StartSession::class)->handle($this->session->refresh(), lecturerOf($this->session));
        $this->workspace->refresh();

        $this->entry->enter($this->member, $this->workspace);
        expect($this->current->role())->toBe($this->workspace->rolesFor($this->member)[0])
            ->and($this->current->isReadOnly())->toBeFalse();
    });

    it('mengganti peran aktif hanya ke peran yang dimiliki', function () {
        app(StartSession::class)->handle($this->session->refresh(), lecturerOf($this->session));
        app(SyncMemberSimRoles::class)->handle($this->workspace->refresh(), $this->member, [SimRole::FrontDesk, SimRole::Cashier], lecturerOf($this->session));

        $this->entry->enter($this->member, $this->workspace, SimRole::Cashier);
        expect($this->current->role())->toBe(SimRole::Cashier);

        $this->entry->enter($this->member, $this->workspace, SimRole::MedicalRecords); // tidak dimiliki
        expect($this->current->role())->toBe(SimRole::FrontDesk);
    });

    it('membuka mode baca untuk dosen pengampu dan menolak orang lain', function () {
        $this->entry->enter(lecturerOf($this->session), $this->workspace);
        expect($this->current->isSupervisor())->toBeTrue();

        expect(fn () => $this->entry->enter(User::factory()->mahasiswa()->create(), $this->workspace))
            ->toThrow(AuthorizationException::class);
        expect(fn () => $this->entry->enter(User::factory()->dosen()->create(), $this->workspace))
            ->toThrow(AuthorizationException::class);
    });

    it('melarang mahasiswa membuka workspace kelompok lain', function () {
        $session = createPracticumSession(studentCount: 6, groupSize: 3);
        [$mine, $other] = app(PrepareSession::class)->handle($session, lecturerOf($session))->all();
        $me = $mine->members()->first();

        expect($me->can('view', $mine))->toBeTrue()
            ->and($me->can('view', $other))->toBeFalse();
    });
});

it('mengubah peran anggota dan mencatat jejaknya', function () {
    $session = createPracticumSession(studentCount: 3, groupSize: 3);
    $workspace = app(PrepareSession::class)->handle($session, lecturerOf($session))->first();
    $member = $workspace->members()->first();

    app(SyncMemberSimRoles::class)->handle($workspace, $member, [SimRole::Coder, SimRole::CareProvider], lecturerOf($session));

    expect($workspace->refresh()->rolesFor($member))->toBe([SimRole::Coder, SimRole::CareProvider]);

    $log = Activity::query()->where('log_name', 'sim')->where('event', 'sim_roles_changed')->sole();
    expect($log->causer_id)->toBe(lecturerOf($session)->id)
        ->and($log->properties['sim_workspace_id'])->toBe($workspace->id);

    expect(fn () => app(SyncMemberSimRoles::class)->handle($workspace, User::factory()->create(), [SimRole::Coder], lecturerOf($session)))
        ->toThrow(BusinessRuleException::class, 'bukan anggota');
});
