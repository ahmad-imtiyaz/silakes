<?php

use App\Actions\Grading\ReopenSubmission;
use App\Actions\Grading\SubmitWork;
use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\CloseSession;
use App\Actions\Scenarios\SaveScenarioFeedbackSetting;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Grading\AnswerKey;
use App\Grading\AnswerKeyCatalog;
use App\Grading\AnswerKeyScope;
use App\Grading\AutoFeedback;
use App\Models\PracticumSession;
use App\Models\Scenario;
use App\Models\SimWorkspace;
use App\Models\Submission;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/*
 * Langkah 21-2 (rancangan 17 bagian A & B): kunci jawaban disaring per unit + peran skenario,
 * lalu dibekukan sebagai umpan balik otomatis yang tampil ke mahasiswa setelah sesi ditutup.
 */

const FEEDBACK_REFLECTION = 'Kami mencocokkan identitas pasien lama sebelum membuat kunjungan baru.';

/**
 * Menautkan unit dan peran ke skenario (menggantikan yang lama).
 *
 * @param  list<string>  $units
 * @param  list<SimRole>  $roles
 */
function scopeScenario(Scenario $scenario, array $units, array $roles): Scenario
{
    $ids = collect($units)->map(fn (string $code) => Unit::query()->firstOrCreate(['code' => $code], ['name' => "Unit {$code}"])->id);
    $scenario->units()->sync($ids);
    $scenario->roleTemplates()->delete();
    foreach ($roles as $role) {
        $scenario->roleTemplates()->create(['sim_role' => $role]);
    }

    return $scenario->refresh();
}

/** @return list<string> kode pemeriksaan (tanpa keterangan) yang lolos saringan */
function scopedKeys(SimWorkspace $workspace): array
{
    return collect((new AnswerKey($workspace->refresh()))->scoped())
        ->map(fn (array $row) => AnswerKeyCatalog::base($row['key']))->unique()->values()->all();
}

function feedbackWorkspace(PracticumSession $session): SimWorkspace
{
    return $session->workspaces()->with('submission')->orderBy('id')->firstOrFail();
}

function feedbackMember(SimWorkspace $workspace): User
{
    return $workspace->members()->values()[0];
}

beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
});

describe('katalog pemeriksaan', function () {
    it('menurunkan peran pelaku dari izin peran simulasi', function () {
        $roles = fn (string $key) => array_map(fn (SimRole $r) => $r->value, AnswerKeyCatalog::roles($key));

        expect($roles('u05b.cost_sheet'))->toBe(['finance_officer'])
            ->and($roles('u02.code:SIM-000001'))->toBe(['coder'])
            ->and($roles('u01.bed_occupancy'))->toBe(['admission'])
            ->and($roles('trap.inactive_jkn'))->toContain('front_desk', 'admission')
            ->and($roles('trap.tidak_dikenal'))->toBe([])
            ->and(AnswerKeyCatalog::unit('u05c.below_minimum:BRG-001'))->toBe('U-05C')
            ->and(AnswerKeyCatalog::mainUnit('U-05B'))->toBe('U-05')
            ->and(AnswerKeyCatalog::mainUnit('U-03'))->toBe('U-03');

        foreach (AnswerKeyCatalog::keys() as $key) {
            expect(AnswerKeyCatalog::roles($key))->not->toBeEmpty("peran pelaku {$key}");
        }
    });

    it('setiap baris kunci jawaban paket RS, data sebulan, dan Puskesmas punya kode yang dikenal', function () {
        $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));

        foreach ([seededWorkspace('A'), monthWorkspace('B'), puskesmasWorkspace('C')] as $workspace) {
            $rows = (new AnswerKey($workspace))->checks();
            expect($rows)->not->toBeEmpty();

            foreach ($rows as $row) {
                expect(AnswerKeyCatalog::known($row['key']))->toBeTrue("kode {$row['key']} ({$row['title']})")
                    ->and($row['unit'])->toBe(AnswerKeyCatalog::unit($row['key']));
            }
        }
    });
});

describe('saringan per unit + peran skenario', function () {
    beforeEach(function () {
        $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
        $this->ws = seededWorkspace();
        $this->scenario = $this->ws->session->scenario;
    });

    it('skenario U-01 dengan Petugas Loket hanya memuat pemeriksaan pendaftaran', function () {
        scopeScenario($this->scenario, ['U-01'], [SimRole::FrontDesk]);
        $key = new AnswerKey($this->ws->refresh());

        expect(scopedKeys($this->ws))->toEqualCanonicalizing(['u01.existing_patient', 'trap.duplicate_patient', 'trap.inactive_jkn', 'u01.new_patients'])
            ->and(count($key->scoped()) + count($key->outsideScope()))->toBe(count($key->checks()))
            ->and(collect($key->outsideScope())->pluck('key'))->toContain('u01.bed_occupancy', 'u05b.cost_sheet');
    });

    it('skenario lintas unit memuat tagihan riwayat & pembayaran ganda, tanpa tagihan pemasok, logistik, dan SDM', function () {
        scopeScenario($this->scenario, ['U-01', 'U-02', 'U-03', 'U-05'], [SimRole::FrontDesk, SimRole::CareProvider, SimRole::Cashier, SimRole::Analyst]);
        $keys = scopedKeys($this->ws);

        expect($keys)->toContain('u01.existing_patient', 'u02.addendum', 'u05b.history_bill', 'trap.duplicate_payment')
            ->not->toContain('u01.bed_occupancy', 'u02.code', 'u02.incomplete_record', 'trap.invoice_price_mismatch', 'u05b.supplier_invoice_paid', 'u05b.cost_sheet')
            ->and(collect($keys)->filter(fn (string $k) => str_starts_with($k, 'u05a.') || str_starts_with($k, 'u05c.') || in_array($k, ['trap.expired_license', 'trap.expired_batch'], true))->all())->toBe([]);
    });

    it('unit tanpa peran pilihan memuat semua pemeriksaan unit itu; skenario tanpa unit tidak menyaring', function () {
        scopeScenario($this->scenario, ['U-05'], []);
        $units = collect((new AnswerKey($this->ws->refresh()))->scoped())->pluck('unit')->unique()->sort()->values()->all();
        expect($units)->toBe(['U-05A', 'U-05B', 'U-05C']);

        scopeScenario($this->scenario, [], []);
        $key = new AnswerKey($this->ws->refresh());
        expect($key->scoped())->toHaveCount(count($key->checks()))
            ->and($key->outsideScope())->toBe([]);
    });

    it('jebakan yang tidak dikenal disaring menurut unitnya saja', function () {
        $scope = new AnswerKeyScope(['U-02'], ['U-02' => ['coder']]);

        expect($scope->includes(['key' => 'trap.baru', 'unit' => 'U-02']))->toBeTrue()
            ->and($scope->includes(['key' => 'trap.baru', 'unit' => 'U-01']))->toBeFalse()
            ->and($scope->includes(['key' => 'u02.addendum', 'unit' => 'U-02']))->toBeFalse()
            ->and($scope->includes(['key' => 'u02.code:SIM-000001', 'unit' => 'U-02']))->toBeTrue();
    });
});

describe('cuplikan umpan balik otomatis', function () {
    beforeEach(function () {
        $this->session = runningGradableSession();
        scopeScenario($this->session->scenario, ['U-01'], [SimRole::FrontDesk]);
        $this->workspace = feedbackWorkspace($this->session->refresh());
        $this->lecturer = $this->session->practicumClass->lecturer;
        $this->feedback = app(AutoFeedback::class);
    });

    it('dibekukan saat dikumpulkan, tetapi baru tampil setelah sesi ditutup', function () {
        $submission = app(SubmitWork::class)->handle($this->workspace->submission, FEEDBACK_REFLECTION, feedbackMember($this->workspace))->refresh();

        $rows = collect($submission->auto_feedback['rows']);
        expect($submission->auto_feedback['taken_at'])->not->toBeNull()
            ->and($rows->pluck('key')->all())->toEqualCanonicalizing(['u01.existing_patient', 'trap.duplicate_patient', 'trap.inactive_jkn', 'u01.new_patients'])
            ->and(array_keys($rows->first()))->toBe(['key', 'unit', 'title', 'expected', 'actual', 'status'])
            ->and($this->feedback->released($submission))->toBeFalse()
            ->and($this->feedback->for($submission))->toBeNull();

        app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);

        $result = $this->feedback->for($submission->refresh());
        expect($this->feedback->released($submission))->toBeTrue()
            ->and($result['rows'])->toHaveCount(4)
            ->and($result['tally']['match'] + $result['tally']['pending'] + $result['tally']['info'])->toBe(4)
            ->and($result['taken_at']->isSameDay(now()))->toBeTrue();
    });

    it('hasil yang dikumpulkan otomatis saat sesi ditutup juga dibekukan', function () {
        $other = $this->session->workspaces()->with('submission')->orderByDesc('id')->firstOrFail();
        expect($other->submission->auto_feedback)->toBeNull();

        app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);

        $submission = $other->submission->refresh();
        expect($submission->status)->toBe(SubmissionStatus::Submitted)
            ->and($submission->auto_feedback['rows'])->toHaveCount(4)
            ->and($this->feedback->for($submission))->not->toBeNull();
    });

    it('dihapus saat dikembalikan dosen atau saat ruang di-reset, lalu dibuat lagi saat dikumpulkan ulang', function () {
        Storage::fake('local');
        $member = feedbackMember($this->workspace);
        $submission = app(SubmitWork::class)->handle($this->workspace->submission, FEEDBACK_REFLECTION, $member);

        app(ReopenSubmission::class)->handle($submission->refresh(), 'Lengkapi pendaftaran pasien lama.', $this->lecturer);
        expect($submission->refresh()->auto_feedback)->toBeNull();

        app(SubmitWork::class)->handle($submission, FEEDBACK_REFLECTION, $member);
        expect($submission->refresh()->auto_feedback)->not->toBeNull();

        app(ArchiveAndResetWorkspace::class)->handle($this->workspace->refresh(), $this->lecturer, 'Mengulang dari awal');
        expect($submission->refresh()->status)->toBe(SubmissionStatus::InProgress)
            ->and($submission->auto_feedback)->toBeNull();
    });

    it('tidak tampil bila dosen mematikannya di skenario', function () {
        app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);
        $submission = $this->workspace->submission->refresh();
        expect($this->feedback->for($submission))->not->toBeNull();

        app(SaveScenarioFeedbackSetting::class)->handle($this->session->scenario, false, $this->lecturer);
        expect($this->feedback->for(Submission::query()->findOrFail($submission->id)))->toBeNull();
    });

    it('hasil kerja lama tanpa cuplikan dibekukan saat pertama kali dibuka setelah sesi ditutup', function () {
        app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);
        $submission = $this->workspace->submission->refresh();
        $submission->forceFill(['auto_feedback' => null])->save();

        expect($this->feedback->for($submission)['rows'])->toHaveCount(4)
            ->and($submission->refresh()->auto_feedback)->not->toBeNull();
    });

    it('paket tanpa kunci jawaban tidak menampilkan umpan balik', function () {
        $this->session->scenario->dataset->update(['traps' => [], 'expected_results' => []]);
        app(CloseSession::class)->handle($this->session->refresh(), $this->lecturer);

        $submission = $this->workspace->submission->refresh();
        expect($submission->auto_feedback['rows'])->toBe([])
            ->and($this->feedback->for($submission))->toBeNull();
    });
});

describe('pengaturan umpan balik di skenario', function () {
    it('bawaannya tampil; pemilik boleh mengubah walau skenario sudah dipakai sesi, dosen lain ditolak', function () {
        $session = runningGradableSession();
        $scenario = $session->scenario;
        $owner = $session->practicumClass->lecturer;

        expect($scenario->show_auto_feedback)->toBeTrue()
            ->and($scenario->isLocked())->toBeTrue();

        app(SaveScenarioFeedbackSetting::class)->handle($scenario, false, $owner);
        expect($scenario->refresh()->show_auto_feedback)->toBeFalse()
            ->and(Activity::query()->where('subject_id', $scenario->id)->where('event', 'scenario_updated')->latest('id')->value('description'))
            ->toContain('disembunyikan dari mahasiswa');

        expect(fn () => app(SaveScenarioFeedbackSetting::class)->handle($scenario, true, User::factory()->dosen()->create()))
            ->toThrow(AuthorizationException::class);
    });
});
