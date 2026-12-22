<?php

use App\Actions\Grading\GradeSubmission;
use App\Actions\Grading\SubmitWork;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Registration\RegisterPatient;
use App\Enums\SessionStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Livewire\Lecturer\Grading\GradeRecapPage;
use App\Livewire\Lecturer\Grading\GradingIndex;
use App\Livewire\Lecturer\Grading\GradingShow;
use App\Livewire\Lecturer\SessionShow;
use App\Livewire\Simulation\Service\Registration;
use App\Livewire\Student\Grades;
use App\Livewire\Student\PracticumShow;
use App\Models\PracticumSession;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\SimGate;
use App\Simulation\WorkspaceEntry;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

const UI_REFLECTION = 'Kami belajar mencocokkan identitas pasien sebelum menyimpan.';

/** @return array{0: PracticumSession, 1: SimWorkspace, 2: User, 3: User} sesi, workspace pertama, mahasiswa, dosen */
function gradingContext(): array
{
    $session = runningGradableSession(studentCount: 6, groupSize: 3);
    $workspace = $session->workspaces()->with('submission')->orderBy('id')->firstOrFail();

    return [$session, $workspace, $workspace->members()->first(), $session->practicumClass->lecturer];
}

/** @return array<int, int> */
function uiScores(PracticumSession $session, array $values): array
{
    return array_combine($session->scenario->rubric->criteria()->orderBy('position')->pluck('id')->all(), $values);
}

describe('mahasiswa', function () {
    it('mencentang langkah, menyimpan draf, lalu mengumpulkan dari halaman praktikum', function () {
        [$session, $workspace, $student] = gradingContext();
        $step = $session->scenario->steps()->orderBy('position')->first();

        $page = Livewire::actingAs($student)->test(PracticumShow::class, ['session' => $session])
            ->assertSee('Langkah praktik')
            ->assertSee('0/3 selesai')
            ->assertSee('Rubrik penilaian')
            ->call('toggleStep', $step->id)
            ->assertSee('1/3 selesai')
            ->assertSee('Dicentang '.$student->name)
            ->set('reflection', 'Draf')
            ->call('saveReflection');

        expect($workspace->submission->refresh()->reflection)->toBe('Draf');

        $page->call('confirmSubmit')->assertHasErrors(['reflection' => 'min']);

        $page->set('reflection', UI_REFLECTION)
            ->call('confirmSubmit')
            ->assertHasNoErrors()
            ->call('submit')
            ->assertSee('Menunggu penilaian dosen')
            ->assertSee('Lihat ruang simulasi (mode baca)')
            ->assertDontSee('Masuk ruang simulasi');

        expect($workspace->submission->refresh()->status)->toBe(SubmissionStatus::Submitted);
    });

    it('melihat nilai, rincian rubrik, dan alasan penyesuaian di halaman Nilai', function () {
        [$session, $workspace, $student, $lecturer] = gradingContext();
        app(SubmitWork::class)->handle($workspace->submission, UI_REFLECTION, $student);
        app(GradeSubmission::class)->handle($workspace->submission, uiScores($session, [3, 2, 4, 4]), 'Alur sudah baik.', [$student->id => ['score' => 70, 'reason' => 'Datang terlambat']], $lecturer);

        Livewire::actingAs($student)->test(Grades::class)
            ->assertSee($session->scenario->title)
            ->assertSee('70')
            ->assertSee('Alur sudah baik.')
            ->assertSee('Nilai disesuaikan untuk Anda')
            ->assertSee('Datang terlambat')
            ->assertSee('Ketepatan prosedur');

        $teammate = $workspace->members()->values()[1];
        Livewire::actingAs($teammate)->test(Grades::class)
            ->assertSee('77,5')
            ->assertDontSee('Nilai disesuaikan untuk Anda');

        $this->actingAs($student)->get(route('student.grades'))->assertOk()->assertSee('Nilai &amp; umpan balik', false);
    });

    it('setelah mengumpulkan, ruang simulasi mode baca: menu peran tampil, tindakan ditolak, isi klinis tetap dibatasi', function () {
        $session = createPracticumSession(studentCount: 3, groupSize: 3, roles: [SimRole::FrontDesk, SimRole::CareProvider, SimRole::Analyst]);
        $lecturer = $session->practicumClass->lecturer;
        app(PrepareSession::class)->handle($session, $lecturer);
        app(StartSession::class)->handle($session->refresh(), $lecturer);
        $workspace = $session->workspaces()->firstOrFail();
        $frontDesk = $workspace->members()->first(fn (User $m) => $workspace->rolesFor($m) === [SimRole::FrontDesk]);
        $analyst = $workspace->members()->first(fn (User $m) => $workspace->rolesFor($m) === [SimRole::Analyst]);
        app(SubmitWork::class)->handle($workspace->submission, UI_REFLECTION, $frontDesk);

        $this->actingAs($frontDesk)->get(route('sim.registration', $workspace))
            ->assertOk()
            ->assertSee('Mode baca')
            ->assertSee('Hasil kerja sudah dikumpulkan');

        Livewire::actingAs($frontDesk)->test(Registration::class, ['workspace' => $workspace])->assertOk();
        app(WorkspaceEntry::class)->enter($frontDesk, $workspace->refresh());
        expect(fn () => app(RegisterPatient::class)->handle(['name' => 'Uji Mode Baca', 'birth_date' => '1990-01-01', 'sex' => 'male']))
            ->toThrow(AuthorizationException::class, 'Mode baca');

        // Mode baca tidak membuka isi klinis bagi petugas loket.
        expect(app(SimGate::class)->allows(SimAbility::ViewClinicalContent))->toBeFalse()
            ->and(app(SimGate::class)->canView(SimAbility::ViewClinicalContent))->toBeFalse();

        $this->actingAs($analyst)->get(route('sim.reports.dashboard', $workspace))->assertOk();
        app(WorkspaceEntry::class)->enter($analyst, $workspace);
        expect(app(SimGate::class)->allows(SimAbility::ViewReports))->toBeTrue()
            ->and(app(SimGate::class)->allows(SimAbility::ManageReports))->toBeFalse();
    });

    it('menampilkan state kosong bila belum ada nilai', function () {
        Livewire::actingAs(User::factory()->mahasiswa()->create())->test(Grades::class)->assertSee('Belum ada nilai');
    });
});

describe('dosen', function () {
    it('melihat yang perlu dinilai di daftar penilaian', function () {
        [$session, $workspace, $student, $lecturer] = gradingContext();
        app(SubmitWork::class)->handle($workspace->submission, UI_REFLECTION, $student);

        Livewire::actingAs($lecturer)->test(GradingIndex::class)
            ->assertSee('Kelompok 1')
            ->assertDontSee('Kelompok 2')
            ->set('tab', 'dikerjakan')
            ->assertSee('Kelompok 2');

        $this->actingAs($lecturer)->get(route('lecturer.grading.index'))->assertOk();
        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.grading.index'))->assertForbidden();
    });

    it('menilai dengan rubrik: nilai dihitung langsung lalu tersimpan', function () {
        [$session, $workspace, $student, $lecturer] = gradingContext();
        app(SubmitWork::class)->handle($workspace->submission, UI_REFLECTION, $student);
        $criteria = $session->scenario->rubric->criteria()->orderBy('position')->pluck('id')->all();

        $page = Livewire::actingAs($lecturer)->test(GradingShow::class, ['submission' => $workspace->submission])
            ->assertSee('Hasil kerja')
            ->assertSee(UI_REFLECTION)
            ->assertSee('Kontribusi anggota')
            ->set("scores.{$criteria[0]}", '3')
            ->set("scores.{$criteria[1]}", '2')
            ->set("scores.{$criteria[2]}", '4')
            ->call('save')
            ->assertHasErrors('grade');

        $page->set("scores.{$criteria[3]}", '4')
            ->assertSet('liveScore', 77.5)
            ->set('feedback', 'Alur sudah baik.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Perbarui nilai');

        $submission = $workspace->submission->refresh();
        expect($submission->status)->toBe(SubmissionStatus::Graded)
            ->and((float) $submission->final_score)->toBe(77.5);
    });

    it('menyesuaikan nilai anggota dan mengembalikan hasil untuk diperbaiki', function () {
        [$session, $workspace, $student, $lecturer] = gradingContext();
        app(SubmitWork::class)->handle($workspace->submission, UI_REFLECTION, $student);

        Livewire::actingAs($lecturer)->test(GradingShow::class, ['submission' => $workspace->submission])
            ->set('reopenReason', 'Tagihan belum dibuat.')
            ->call('reopen')
            ->assertHasNoErrors();

        expect($workspace->submission->refresh()->status)->toBe(SubmissionStatus::InProgress);

        Livewire::actingAs($student)->test(PracticumShow::class, ['session' => $session])
            ->assertSee('Dikembalikan dosen untuk diperbaiki')
            ->assertSee('Tagihan belum dibuat.');

        app(SubmitWork::class)->handle($workspace->submission->refresh(), UI_REFLECTION, $student);
        $teammate = $workspace->members()->values()[1];
        $scores = uiScores($session, [4, 4, 4, 4]);

        Livewire::actingAs($lecturer)->test(GradingShow::class, ['submission' => $workspace->submission->refresh()])
            ->set('scores', $scores)
            ->set('adjust', true)
            ->set("adjustments.{$teammate->id}.score", '60')
            ->call('save')
            ->assertHasErrors('grade')
            ->set("adjustments.{$teammate->id}.reason", 'Tidak hadir separuh sesi')
            ->call('save')
            ->assertHasNoErrors();

        expect($workspace->submission->refresh()->scoreFor($teammate))->toBe(60.0);
    });

    it('menolak dosen lain membuka lembar penilaian', function () {
        [, $workspace] = gradingContext();

        $this->actingAs(User::factory()->dosen()->create())
            ->get(route('lecturer.grading.show', $workspace->submission))
            ->assertForbidden();
    });

    it('menutup sesi dari halaman sesi', function () {
        [$session, , , $lecturer] = gradingContext();

        Livewire::actingAs($lecturer)->test(SessionShow::class, ['session' => $session])
            ->assertSee('Tutup sesi')
            ->call('closeSession');

        expect($session->refresh()->status)->toBe(SessionStatus::Closed)
            ->and($session->workspaces()->first()->submission->status)->toBe(SubmissionStatus::Submitted);
    });

    it('melihat rekap nilai, mengunduh Excel/CSV, dan membuka versi cetak', function () {
        [$session, $workspace, $student, $lecturer] = gradingContext();
        app(SubmitWork::class)->handle($workspace->submission, UI_REFLECTION, $student);
        app(GradeSubmission::class)->handle($workspace->submission, uiScores($session, [3, 2, 4, 4]), null, [], $lecturer);

        Livewire::actingAs($lecturer)->test(GradeRecapPage::class, ['session' => $session])
            ->assertSee('Rekap nilai')
            ->assertSee($student->nim)
            ->assertSee('77,5')
            ->assertSee('3 / 6');

        $this->actingAs($lecturer)->get(route('lecturer.grading.export', [$session, 'xlsx']))
            ->assertOk()
            ->assertHeader('content-disposition');

        $csv = $this->actingAs($lecturer)->get(route('lecturer.grading.export', [$session, 'csv']));
        $csv->assertOk();
        expect($csv->streamedContent())->toContain('Nilai akhir')->toContain('77,5')->toContain($student->nim);

        $this->actingAs($lecturer)->get(route('lecturer.grading.print', $session))
            ->assertOk()
            ->assertSee('Rekap Nilai Praktikum')
            ->assertSee($student->name);

        $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.grading.export', [$session, 'csv']))->assertForbidden();
    });
});
