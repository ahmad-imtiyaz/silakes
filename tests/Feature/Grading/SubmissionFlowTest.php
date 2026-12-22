<?php

use App\Actions\Grading\GradeSubmission;
use App\Actions\Grading\ReopenSubmission;
use App\Actions\Grading\SaveReflection;
use App\Actions\Grading\SubmitWork;
use App\Actions\Grading\ToggleStep;
use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\CloseSession;
use App\Enums\ScenarioMode;
use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\GradeRecap;
use App\Models\PracticumSession;
use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

const REFLECTION = 'Kami belajar mencocokkan dua identitas sebelum menyimpan data pasien.';

function firstWorkspace(PracticumSession $session): SimWorkspace
{
    return $session->workspaces()->with('submission')->orderBy('id')->firstOrFail();
}

function memberOf(SimWorkspace $workspace, int $index = 0): User
{
    return $workspace->members()->values()[$index];
}

/** @return array<int, int> id kriteria => skor, urut posisi */
function rubricScores(PracticumSession $session, array $scores): array
{
    $ids = $session->scenario->rubric->criteria()->orderBy('position')->pluck('id')->all();

    return array_combine($ids, $scores);
}

describe('mahasiswa mengerjakan dan mengumpulkan', function () {
    it('anggota mencentang dan membatalkan langkah, tercatat siapa yang mencentang', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        $step = $session->scenario->steps()->first();
        $member = memberOf($workspace, 1);

        $progress = app(ToggleStep::class)->handle($workspace, $step, $member, true);
        expect($progress->done_by)->toBe($member->id)
            ->and($workspace->stepProgress()->count())->toBe(1);

        app(ToggleStep::class)->handle($workspace, $step, $member, false);
        expect($workspace->stepProgress()->count())->toBe(0);
    });

    it('menolak mahasiswa dari kelompok lain dan langkah dari skenario lain', function () {
        $session = runningGradableSession();
        [$mine, $other] = $session->workspaces()->orderBy('id')->get()->all();
        $step = $session->scenario->steps()->first();

        expect(fn () => app(ToggleStep::class)->handle($mine, $step, memberOf($other), true))
            ->toThrow(AuthorizationException::class);

        $foreign = runningGradableSession()->scenario->steps()->first();
        expect(fn () => app(ToggleStep::class)->handle($mine, $foreign, memberOf($mine), true))
            ->toThrow(BusinessRuleException::class, 'bukan bagian dari skenario');
    });

    it('menyimpan draf refleksi lalu mengumpulkan; ruang simulasi menjadi mode baca', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        $member = memberOf($workspace);

        app(SaveReflection::class)->handle($workspace->submission, 'Draf awal', $member);
        expect($workspace->submission->refresh()->reflection)->toBe('Draf awal')
            ->and(Gate::forUser($member)->allows('work', $workspace))->toBeTrue();

        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, $member);

        $submission = $workspace->submission->refresh();
        expect($submission->status)->toBe(SubmissionStatus::Submitted)
            ->and($submission->submitted_at)->not->toBeNull()
            ->and(Gate::forUser($member)->allows('work', $workspace->refresh()))->toBeFalse()
            ->and(Gate::forUser($member)->allows('view', $workspace))->toBeTrue()
            ->and(Activity::query()->where('event', 'submission_submitted')->where('subject_id', $submission->id)->exists())->toBeTrue();

        expect(fn () => app(ToggleStep::class)->handle($workspace, $session->scenario->steps()->first(), $member, true))
            ->toThrow(AuthorizationException::class);
    });

    it('mewajibkan refleksi minimal 20 karakter', function () {
        $workspace = firstWorkspace(runningGradableSession());

        expect(fn () => app(SubmitWork::class)->handle($workspace->submission, 'singkat', memberOf($workspace)))
            ->toThrow(BusinessRuleException::class, 'minimal 20 karakter');
    });

    it('tidak bisa mengumpulkan bila sesi belum berjalan', function () {
        $session = runningGradableSession();
        $session->update(['status' => SessionStatus::Ready]);
        $workspace = firstWorkspace($session);

        expect(fn () => app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace)))
            ->toThrow(AuthorizationException::class);
    });

    it('dosen bisa mengembalikan hasil untuk diperbaiki dengan catatan', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace));

        expect(fn () => app(ReopenSubmission::class)->handle($workspace->submission, '  ', $session->practicumClass->lecturer))
            ->toThrow(BusinessRuleException::class);
        expect(fn () => app(ReopenSubmission::class)->handle($workspace->submission, 'Lengkapi RME', User::factory()->dosen()->create()))
            ->toThrow(AuthorizationException::class);

        app(ReopenSubmission::class)->handle($workspace->submission, 'Tagihan belum dibuat, lengkapi dulu.', $session->practicumClass->lecturer);

        $submission = $workspace->submission->refresh();
        expect($submission->status)->toBe(SubmissionStatus::InProgress)
            ->and($submission->feedback)->toBe('Tagihan belum dibuat, lengkapi dulu.')
            ->and(Gate::forUser(memberOf($workspace))->allows('work', $workspace->refresh()))->toBeTrue();
    });

    it('reset mengembalikan hasil yang sudah dikumpulkan ke status dikerjakan', function () {
        Storage::fake('local');
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        app(ToggleStep::class)->handle($workspace, $session->scenario->steps()->first(), memberOf($workspace), true);
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace));

        app(ArchiveAndResetWorkspace::class)->handle($workspace->refresh(), $session->practicumClass->lecturer, 'Mengulang dari awal');

        expect($workspace->submission->refresh()->status)->toBe(SubmissionStatus::InProgress)
            ->and($workspace->stepProgress()->count())->toBe(0);
    });
});

describe('dosen menilai dengan rubrik', function () {
    it('menghitung nilai akhir 77,5 dan mencatat penilai', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        $lecturer = $session->practicumClass->lecturer;
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace));

        $submission = app(GradeSubmission::class)->handle($workspace->submission, rubricScores($session, [3, 2, 4, 4]), 'Alur sudah baik.', [], $lecturer);

        expect($submission->status)->toBe(SubmissionStatus::Graded)
            ->and((float) $submission->final_score)->toBe(77.5)
            ->and($submission->graded_by)->toBe($lecturer->id)
            ->and($submission->feedback)->toBe('Alur sudah baik.')
            ->and($submission->scores()->count())->toBe(4)
            ->and($submission->scoreFor(memberOf($workspace)))->toBe(77.5)
            ->and(Activity::query()->where('log_name', 'app')->where('event', 'submission_graded')->exists())->toBeTrue();
    });

    it('menolak menilai hasil yang belum dikumpulkan', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);

        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, rubricScores($session, [4, 4, 4, 4]), null, [], $session->practicumClass->lecturer))
            ->toThrow(BusinessRuleException::class, 'belum dikumpulkan');
    });

    it('hanya dosen pengampu yang boleh menilai', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace));
        $scores = rubricScores($session, [4, 4, 4, 4]);

        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [], User::factory()->dosen()->create()))
            ->toThrow(AuthorizationException::class);
        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [], memberOf($workspace)))
            ->toThrow(AuthorizationException::class);
    });

    it('mewajibkan skor semua kriteria dalam skala 1–4', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        $lecturer = $session->practicumClass->lecturer;
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace));
        $scores = rubricScores($session, [3, 2, 4, 4]);

        $partial = $scores;
        array_pop($partial);
        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $partial, null, [], $lecturer))
            ->toThrow(BusinessRuleException::class, 'Belum dinilai: Etika');

        $scores[array_key_first($scores)] = 5;
        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [], $lecturer))
            ->toThrow(BusinessRuleException::class, 'harus 1 sampai 4');
    });

    it('menyesuaikan nilai per anggota dengan alasan wajib', function () {
        $session = runningGradableSession();
        $workspace = firstWorkspace($session);
        $lecturer = $session->practicumClass->lecturer;
        [$a, $b] = [memberOf($workspace), memberOf($workspace, 1)];
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, $a);
        $scores = rubricScores($session, [3, 2, 4, 4]);

        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [$b->id => ['score' => 60, 'reason' => '']], $lecturer))
            ->toThrow(BusinessRuleException::class, 'alasan');
        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [$b->id => ['score' => 120, 'reason' => 'Tidak ikut']], $lecturer))
            ->toThrow(BusinessRuleException::class, '0 sampai 100');

        $outsider = memberOf($session->workspaces()->orderByDesc('id')->first());
        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [$outsider->id => ['score' => 60, 'reason' => 'Tidak ikut']], $lecturer))
            ->toThrow(BusinessRuleException::class, 'anggota kelompok ini');

        $submission = app(GradeSubmission::class)->handle($workspace->submission, $scores, null, [$b->id => ['score' => 60, 'reason' => 'Datang terlambat 1 jam']], $lecturer);

        expect($submission->scoreFor($a))->toBe(77.5)
            ->and($submission->scoreFor($b))->toBe(60.0)
            ->and($submission->adjustmentFor($b)->reason)->toBe('Datang terlambat 1 jam');

        // Menilai ulang tanpa penyesuaian menghapus penyesuaian lama dan tercatat sebagai perbaikan nilai.
        $submission = app(GradeSubmission::class)->handle($submission, rubricScores($session, [4, 4, 4, 4]), null, [], $lecturer);
        expect($submission->scoreFor($b))->toBe(100.0)
            ->and($submission->memberAdjustments()->count())->toBe(0);

        $log = Activity::query()->where('event', 'submission_regraded')->latest('id')->first();
        expect($log->getProperty('previous_score'))->toBe(77.5)
            ->and($log->getProperty('final_score'))->toEqual(100);
    });

    it('menolak penyesuaian per anggota pada mode individu', function () {
        $session = runningGradableSession(mode: ScenarioMode::Individual, studentCount: 2);
        $workspace = firstWorkspace($session);
        $student = memberOf($workspace);
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, $student);

        expect(fn () => app(GradeSubmission::class)->handle($workspace->submission, rubricScores($session, [4, 4, 4, 4]), null, [$student->id => ['score' => 50, 'reason' => 'Uji coba']], $session->practicumClass->lecturer))
            ->toThrow(BusinessRuleException::class, 'mode kelompok');
    });
});

describe('menutup sesi', function () {
    it('mengumpulkan otomatis hasil yang belum dikumpulkan, lalu menjadi Dinilai setelah semua dinilai', function () {
        $session = runningGradableSession();
        $lecturer = $session->practicumClass->lecturer;
        [$first, $second] = $session->workspaces()->with('submission')->orderBy('id')->get()->all();
        app(SubmitWork::class)->handle($first->submission, REFLECTION, memberOf($first));

        expect(fn () => app(CloseSession::class)->handle($session, memberOf($first)))->toThrow(AuthorizationException::class);

        expect(app(CloseSession::class)->handle($session, $lecturer))->toBe(1)
            ->and($session->refresh()->status)->toBe(SessionStatus::Closed)
            ->and($second->submission->refresh()->status)->toBe(SubmissionStatus::Submitted)
            ->and(Gate::forUser(memberOf($second))->allows('work', $second->refresh()))->toBeFalse();

        expect(fn () => app(CloseSession::class)->handle($session->refresh(), $lecturer))
            ->toThrow(BusinessRuleException::class);

        // Dikembalikan tidak bisa lagi karena sesi sudah ditutup.
        expect(fn () => app(ReopenSubmission::class)->handle($second->submission, 'Perbaiki', $lecturer))
            ->toThrow(BusinessRuleException::class, 'sudah ditutup');

        app(GradeSubmission::class)->handle($first->submission->refresh(), rubricScores($session, [4, 4, 4, 4]), null, [], $lecturer);
        expect($session->refresh()->status)->toBe(SessionStatus::Closed);

        app(GradeSubmission::class)->handle($second->submission->refresh(), rubricScores($session, [2, 2, 2, 2]), null, [], $lecturer);
        expect($session->refresh()->status)->toBe(SessionStatus::Evaluated);
    });
});

describe('rekap nilai', function () {
    it('membuat satu baris per mahasiswa dengan nilai kelompok atau nilai penyesuaian', function () {
        $session = runningGradableSession(studentCount: 6, groupSize: 3);
        $lecturer = $session->practicumClass->lecturer;
        $workspace = firstWorkspace($session);
        $late = memberOf($workspace, 2);
        app(SubmitWork::class)->handle($workspace->submission, REFLECTION, memberOf($workspace));
        app(GradeSubmission::class)->handle($workspace->submission, rubricScores($session, [3, 2, 4, 4]), null, [$late->id => ['score' => 70, 'reason' => 'Terlambat']], $lecturer);

        $recap = GradeRecap::for($session->refresh());

        expect($recap->rows)->toHaveCount(6)
            ->and($recap->stats['graded'])->toBe(3)
            ->and($recap->stats['pending'])->toBe(3)
            ->and($recap->stats['average'])->toBe(round((77.5 + 77.5 + 70) / 3, 2))
            ->and($recap->stats['max'])->toBe(77.5)
            ->and($recap->stats['min'])->toBe(70.0);

        $row = collect($recap->rows)->firstWhere('name', $late->name);
        expect($row['rubric_score'])->toBe(77.5)
            ->and($row['adjusted'])->toBe(70.0)
            ->and($row['final'])->toBe(70.0)
            ->and($row['reason'])->toBe('Terlambat')
            ->and(array_values($row['scores']))->toBe([3, 2, 4, 4]);

        $ungraded = collect($recap->rows)->first(fn ($r) => $r['final'] === null);
        expect($ungraded['status'])->toBe('Dikerjakan');

        expect(GradeRecap::number(77.5))->toBe('77,5')
            ->and(GradeRecap::number(80.0))->toBe('80')
            ->and(GradeRecap::number(null))->toBe('–');
    });
});
