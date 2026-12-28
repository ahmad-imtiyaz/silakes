<?php

use App\Actions\Grading\SubmitWork;
use App\Actions\Grading\ToggleStep;
use App\Actions\Practicum\CheckInAttendance;
use App\Actions\Practicum\DeleteSessionObservation;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\RecordSessionObservation;
use App\Actions\Practicum\StartSession;
use App\Enums\GroupProgressStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Grading\WorkSummary;
use App\Models\PracticumSession;
use App\Models\SessionObservation;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Practicum\SessionMonitor;
use App\Simulation\SimActivity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(8, 0));
    $this->session = createPracticumSession(studentCount: 6, groupSize: 3);
    $this->session->scenario->steps()->createMany([
        ['position' => 1, 'instruction' => 'Daftarkan pasien lama', 'required_sim_role' => SimRole::FrontDesk],
        ['position' => 2, 'instruction' => 'Lengkapi RME', 'required_sim_role' => SimRole::MedicalRecords],
        ['position' => 3, 'instruction' => 'Terima pembayaran', 'required_sim_role' => SimRole::Cashier],
    ]);
    $this->lecturer = $this->session->practicumClass->lecturer;
    [$this->first, $this->second] = app(PrepareSession::class)->handle($this->session, $this->lecturer)->all();
    app(StartSession::class)->handle($this->session->refresh(), $this->lecturer);
    $this->session->refresh();
});

/** Mencatat satu tindakan simulasi atas nama anggota ruang (seperti action modul). */
function monitorLog(SimWorkspace $workspace, User $member, string $event, string $description): void
{
    asSimRole($workspace, SimRole::FrontDesk, fn () => app(SimActivity::class)->log($event, $description, workspace: $workspace, causer: $member));
}

function monitorGroup(SessionMonitor $monitor, SimWorkspace $workspace): array
{
    return collect($monitor->groups())->firstOrFail(fn (array $g) => $g['workspace']->is($workspace));
}

it('menghitung presensi, langkah, status kerja, dan tanda perlu perhatian per kelompok', function () {
    $session = $this->session;
    $firstMembers = $this->first->members();
    $secondMembers = $this->second->members();

    // Kelompok 1: semua hadir, bekerja, dua langkah selesai.
    foreach ($firstMembers as $member) {
        app(CheckInAttendance::class)->handle($session, $member, $session->attendance_code);
    }
    // Kelompok 2: satu anggota hadir saja, belum bekerja.
    app(CheckInAttendance::class)->handle($session, $secondMembers->first(), $session->attendance_code);

    $this->travel(10)->minutes();
    monitorLog($this->first, $firstMembers[0], 'patient_registered', 'Pasien baru didaftarkan');
    monitorLog($this->first, $firstMembers[0], 'visit_registered', 'Kunjungan baru didaftarkan');
    monitorLog($this->first, $firstMembers[1], 'visit_registered', 'Kunjungan baru didaftarkan');
    $steps = $session->scenario->steps()->orderBy('position')->get();
    app(ToggleStep::class)->handle($this->first, $steps[0], $firstMembers[0], true);
    app(ToggleStep::class)->handle($this->first, $steps[1], $firstMembers[1], true);

    $monitor = new SessionMonitor($session->refresh());
    $first = monitorGroup($monitor, $this->first);
    $second = monitorGroup($monitor, $this->second);

    expect($first['status'])->toBe(GroupProgressStatus::Working)
        ->and($first['steps_done'])->toBe(2)->and($first['steps_total'])->toBe(3)
        ->and($first['actions'])->toBe(3)
        ->and($first['last']->description)->toBe('Kunjungan baru didaftarkan')
        ->and($first['attention'])->toBe([])
        ->and($first['members'][0]['actions'])->toBe(2)
        ->and($first['members'][1]['actions'])->toBe(1)
        ->and($first['members'][2]['actions'])->toBe(0)
        ->and($first['members'][0]['attendance'])->not->toBeNull()
        ->and($second['status'])->toBe(GroupProgressStatus::NotStarted)
        ->and($second['attention'])->toBe(['2 anggota belum hadir']);

    // Yang perlu perhatian tampil lebih dulu.
    expect($monitor->groups()[0]['workspace']->is($this->second))->toBeTrue();

    expect($monitor->totals())->toMatchArray([
        'present' => 4, 'students' => 6, 'groups' => 2, 'active' => 1, 'attention' => 1, 'submitted' => 0,
    ])->and($monitor->totals()['steps_percent'])->toBe(33.3);

    $summary = $monitor->stepSummary();
    expect(array_map(fn ($s) => $s['done'], $summary))->toBe([1, 1, 0])
        ->and($summary[0]['total'])->toBe(2);

    // 20 menit kemudian kelompok 1 diam, kelompok 2 belum bertindak sejak sesi dimulai, lalu 30+ menit tanpa langkah.
    $this->travel(25)->minutes();
    $monitor = new SessionMonitor($session->refresh());
    $first = monitorGroup($monitor, $this->first);
    $second = monitorGroup($monitor, $this->second);
    expect($first['status'])->toBe(GroupProgressStatus::Idle)
        ->and($first['attention'])->toBe(['Tidak ada tindakan sejak 08:10'])
        ->and($second['status'])->toBe(GroupProgressStatus::NotStarted)
        ->and($second['attention'])->toBe(['Belum ada tindakan sejak 08:00', 'Belum ada langkah yang dicentang', '2 anggota belum hadir']);
});

it('menyamakan hasil kerja per kelompok dengan kartu lembar penilaian dan menyaring aliran aktivitas', function () {
    $members = $this->first->members();
    monitorLog($this->first, $members[0], 'patient_registered', 'Pasien baru didaftarkan');
    monitorLog($this->first, $members[0], 'leave_rejected', 'Cuti ditolak');
    monitorLog($this->first, $members[1], 'overtime_approved', 'Lembur disetujui');
    monitorLog($this->second, $this->second->members()->first(), 'payment_recorded', 'Pembayaran dicatat');

    $monitor = new SessionMonitor($this->session->refresh());
    $outputs = $monitor->outputs();
    $rows = collect($outputs['rows'])->keyBy('label');

    expect($outputs['groups'])->toBe(['Kelompok 1', 'Kelompok 2'])
        ->and($rows->keys()->all())->toBe(['Pasien baru didaftarkan', 'Pembayaran dicatat', 'Cuti/lembur diputuskan (U-05A)'])
        ->and($rows['Pasien baru didaftarkan']['values'])->toBe([1, 0])
        ->and($rows['Cuti/lembur diputuskan (U-05A)']['values'])->toBe([2, 0])
        ->and($rows['Pembayaran dicatat']['values'])->toBe([0, 1]);

    // Sama dengan kartu Hasil kerja lembar penilaian.
    $cards = collect((new WorkSummary($this->first))->outputs())->pluck('value', 'label');
    expect($cards['Cuti/lembur diputuskan (U-05A)'])->toBe(2)->and($cards['Pasien baru didaftarkan'])->toBe(1);

    expect($monitor->feed())->toHaveCount(4)
        ->and($monitor->feed()->first()->description)->toBe('Pembayaran dicatat')
        ->and($monitor->feed($this->first->id)->pluck('description')->all())->toBe(['Lembur disetujui', 'Cuti ditolak', 'Pasien baru didaftarkan'])
        ->and($monitor->feed($this->first->id)->first()->causer->is($members[1]))->toBeTrue();
});

it('menghitung ulang hanya percobaan terakhir setelah reset dan menandai kelompok yang sudah mengumpulkan', function () {
    $members = $this->first->members();
    monitorLog($this->first, $members[0], 'patient_registered', 'Pasien baru didaftarkan');
    $this->travel(5)->minutes();
    $this->first->update(['seeded_at' => now()]); // seperti setelah arsip & reset
    $this->travel(1)->minutes();
    monitorLog($this->first, $members[0], 'visit_registered', 'Kunjungan baru didaftarkan');

    app(SubmitWork::class)->handle($this->second->submission, 'Refleksi kelompok 2.', $this->second->members()->first());

    $monitor = new SessionMonitor($this->session->refresh());
    expect(monitorGroup($monitor, $this->first)['actions'])->toBe(1)
        ->and(monitorGroup($monitor, $this->second)['status'])->toBe(GroupProgressStatus::Submitted)
        ->and(monitorGroup($monitor, $this->second)['attention'])->toBe([])
        ->and($monitor->totals()['submitted'])->toBe(1);
});

it('mencatat dan menghapus observasi dosen dengan aturan penulis dan status sesi', function () {
    $observation = app(RecordSessionObservation::class)->handle($this->session, $this->lecturer, '  Kelompok 1 bingung memilih pasien lama.  ', $this->first->id);
    app(RecordSessionObservation::class)->handle($this->session, $this->lecturer, 'Proyektor sempat mati 5 menit.');

    expect($observation->note)->toBe('Kelompok 1 bingung memilih pasien lama.')
        ->and($observation->sim_workspace_id)->toBe($this->first->id)
        ->and((new SessionMonitor($this->session))->observations()->pluck('note')->all())->toBe(['Proyektor sempat mati 5 menit.', 'Kelompok 1 bingung memilih pasien lama.']);

    // Kelompok dari sesi lain ditolak; catatan kosong ditolak.
    $otherSession = createPracticumSession(studentCount: 3, groupSize: 3);
    $foreign = app(PrepareSession::class)->handle($otherSession, $otherSession->practicumClass->lecturer)->first();
    expect(fn () => app(RecordSessionObservation::class)->handle($this->session, $this->lecturer, 'x', $foreign->id))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(RecordSessionObservation::class)->handle($this->session, $this->lecturer, '   '))->toThrow(ValidationException::class)
        ->and(fn () => app(RecordSessionObservation::class)->handle($this->session, $otherSession->practicumClass->lecturer, 'Bukan sesi saya'))->toThrow(AuthorizationException::class);

    // Hanya penulis; tidak bisa setelah sesi dinilai.
    app(DeleteSessionObservation::class)->handle($observation, $this->lecturer);
    expect(SessionObservation::query()->count())->toBe(1);

    $last = SessionObservation::query()->firstOrFail();
    $this->session->update(['status' => 'evaluated']);
    expect(fn () => app(DeleteSessionObservation::class)->handle($last->refresh(), $this->lecturer))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(RecordSessionObservation::class)->handle($this->session->refresh(), $this->lecturer, 'Terlambat'))->toThrow(BusinessRuleException::class);
});

it('menyusun daftar hadir semua mahasiswa kelas beserta kelompok dan jam presensi', function () {
    $member = $this->first->members()->first();
    $this->travel(7)->minutes();
    app(CheckInAttendance::class)->handle($this->session, $member, $this->session->attendance_code);

    $rows = collect((new SessionMonitor($this->session->refresh()))->attendanceRows());

    expect($rows)->toHaveCount(6)
        ->and($rows->pluck('user.name')->all())->toBe($rows->pluck('user.name')->sort()->values()->all())
        ->and($rows->firstWhere('user.id', $member->id)['group'])->toBe('Kelompok 1')
        ->and($rows->firstWhere('user.id', $member->id)['attendance']->checked_in_at->format('H:i'))->toBe('08:07')
        ->and($rows->whereNull('attendance'))->toHaveCount(5);
});

it('tidak menghitung apa pun untuk sesi yang belum disiapkan', function () {
    $session = createPracticumSession();
    $monitor = new SessionMonitor($session);

    expect($monitor->groups())->toBe([])
        ->and($monitor->outputs()['rows'])->toBe([])
        ->and($monitor->feed())->toHaveCount(0)
        ->and($monitor->totals()['steps_percent'])->toBeNull()
        ->and($monitor->isLive())->toBeFalse();
    expect(PracticumSession::query()->count())->toBe(2);
});
