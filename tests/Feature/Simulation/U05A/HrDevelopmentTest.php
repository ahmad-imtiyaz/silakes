<?php

use App\Actions\Simulation\Hr\AssignOrientationMentor;
use App\Actions\Simulation\Hr\CancelStaffRequest;
use App\Actions\Simulation\Hr\CheckOrientationItem;
use App\Actions\Simulation\Hr\CompleteOrientation;
use App\Actions\Simulation\Hr\DecideJobDescription;
use App\Actions\Simulation\Hr\DecideSelectionResult;
use App\Actions\Simulation\Hr\DecideStaffRequest;
use App\Actions\Simulation\Hr\DecideTraining;
use App\Actions\Simulation\Hr\FinalizeWorkloadAnalysis;
use App\Actions\Simulation\Hr\RecordTrainingResults;
use App\Actions\Simulation\Hr\SaveJobDescription;
use App\Actions\Simulation\Hr\SaveStaffRequest;
use App\Actions\Simulation\Hr\SaveTraining;
use App\Actions\Simulation\Hr\SaveWorkloadAnalysis;
use App\Actions\Simulation\Hr\ScoreInterview;
use App\Actions\Simulation\Hr\ScreenApplicant;
use App\Actions\Simulation\Hr\SubmitJobDescription;
use App\Actions\Simulation\Hr\SubmitSelectionResult;
use App\Actions\Simulation\Hr\SubmitStaffRequest;
use App\Enums\ApplicantAdminStatus;
use App\Enums\ApplicantDecision;
use App\Enums\EducationLevel;
use App\Enums\EmployeeDocumentType;
use App\Enums\EmploymentType;
use App\Enums\OrientationItemCategory;
use App\Enums\OrientationStatus;
use App\Enums\SimRole;
use App\Enums\StaffRequestStatus;
use App\Enums\TrainingNeedSource;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimOrientationItem;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimTraining;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Hr\ApplicantScreening;
use App\Simulation\Hr\EmployeeDocuments;
use App\Simulation\Hr\SelectionRanking;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\TrainingHours;
use App\Simulation\Hr\TrainingNeed;
use App\Simulation\Hr\TrainingNeeds;
use App\Simulation\Hr\WorkloadCase;
use App\Simulation\SimTables;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05A pengembangan, backend bagian pertama (langkah 23-2): rekrutmen dari lembar ABK + lamaran fiktif paket,
 * orientasi pegawai baru, kebutuhan & kegiatan pelatihan (sertifikat lulus masuk register dokumen).
 * Rancangan: docs/erd/19-u05a-pengembangan.md. Tanggal muat dikunci Senin 15 Feb 2027 09.00.
 */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-15 09:00'));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function hdvEmployee(string $number): SimEmployee
{
    return SimEmployee::query()->where('employee_number', $number)->firstOrFail();
}

function hdvApplicant(string $code): SimApplicant
{
    return SimApplicant::query()->where('applicant_code', $code)->firstOrFail();
}

/** Lembar ABK perekam medis Unit RM yang sudah final (kebutuhan 5, tersedia 3, usulan +2). */
function hdvFinalWorkload(SimWorkspace $ws): SimWorkloadAnalysis
{
    return asSimRole($ws, SimRole::HrOfficer, function () use ($ws) {
        $analysis = app(SaveWorkloadAnalysis::class)->handle(WorkloadCase::for($ws)->formData());

        return app(FinalizeWorkloadAnalysis::class)->handle($analysis);
    });
}

/** Uraian jabatan Perekam Medis Pelaksana yang sudah disetujui Pimpinan dan berlaku. */
function hdvApprovedJob(SimWorkspace $ws): void
{
    $job = asSimRole($ws, SimRole::HrOfficer, function () {
        $job = app(SaveJobDescription::class)->handle([
            'position' => 'Perekam Medis Pelaksana',
            'sim_service_unit_id' => simUnit('RM')->id,
            'purpose' => 'Mengelola rekam medis pasien agar lengkap, akurat, dan aman (simulasi).',
            'duties' => ['Menyediakan dan mengembalikan berkas rekam medis', 'Mengode diagnosis dan tindakan'],
            'responsibilities' => ['Kerahasiaan rekam medis'],
            'outputs' => ['Berkas rekam medis lengkap'],
            'competencies' => ['Klasifikasi dan kodefikasi penyakit'],
            'qualifications' => ['D3 Rekam Medis dan Informasi Kesehatan', 'STR perekam medis'],
            'effective_from' => '2027-02-01',
        ]);

        return app(SubmitJobDescription::class)->handle($job);
    });

    asSimRole($ws, SimRole::Executive, fn () => app(DecideJobDescription::class)->approve($job));
}

/** Permintaan tenaga dari lembar ABK, diajukan dan disetujui (lowongan dibuka, lamaran masuk). */
function hdvOpenRequest(SimWorkspace $ws): SimStaffRequest
{
    $analysis = hdvFinalWorkload($ws);
    hdvApprovedJob($ws);

    $request = asSimRole($ws, SimRole::HrOfficer, function () use ($analysis) {
        $save = app(SaveStaffRequest::class);
        $request = $save->handle($save->defaultsFromWorkload($analysis));

        return app(SubmitStaffRequest::class)->handle($request);
    });

    return asSimRole($ws, SimRole::Executive, fn () => app(DecideStaffRequest::class)->approve($request));
}

/** Seleksi sesuai kunci jawaban: PLM-0003 & PLM-0005 tidak lolos administrasi, wawancara memakai nilai rujukan. */
function hdvRunSelection(SimWorkspace $ws): void
{
    asSimRole($ws, SimRole::HrOfficer, function () {
        foreach (['PLM-0001', 'PLM-0002', 'PLM-0004', 'PLM-0006'] as $code) {
            app(ScreenApplicant::class)->handle(hdvApplicant($code), true);
        }
        foreach (['PLM-0003', 'PLM-0005'] as $code) {
            app(ScreenApplicant::class)->handle(hdvApplicant($code), false);
        }
    });

    asSimRole($ws, SimRole::UnitHead, function () {
        foreach (['PLM-0001' => 85, 'PLM-0002' => 78, 'PLM-0004' => 82, 'PLM-0006' => 70] as $code => $score) {
            app(ScoreInterview::class)->handle(hdvApplicant($code), $score);
        }
    });
}

test('paket data memuat pegawai baru PGW-029 masa orientasi, riwayat pelatihan, dan belum ada lamaran', function () {
    inWorkspace($this->ws, function () {
        $new = hdvEmployee('PGW-029');
        $documents = $new->documents->keyBy(fn (SimEmployeeDocument $d) => $d->type->value);

        expect(SimEmployee::query()->count())->toBe(29)
            ->and(SimEmployee::query()->where('is_active', true)->count())->toBe(28)
            ->and($new->started_on->toDateString())->toBe('2027-02-08')
            ->and($new->employment_type)->toBe(EmploymentType::Contract)
            ->and($new->serviceUnit->code)->toBe('IGD')
            ->and($new->costCenter->code)->toBe('PB-04')
            ->and($documents->keys()->sort()->values()->all())->toBe(['contract', 'diploma', 'sip', 'str'])
            ->and($documents->every(fn (SimEmployeeDocument $d) => $d->verification_status === VerificationStatus::Verified))->toBeTrue()
            ->and($documents['contract']->expires_on->toDateString())->toBe('2028-02-07')
            ->and(app(StaffCounter::class)->available(simUnit('RM')->id, 'Perekam medis'))->toBe(3)
            ->and(SimApplicant::query()->count())->toBe(0);

        $orientation = SimOrientation::query()->with('items')->sole();
        expect($orientation->orientation_number)->toBe('ORT-0001')
            ->and($orientation->sim_employee_id)->toBe($new->id)
            ->and($orientation->status)->toBe(OrientationStatus::InProgress)
            ->and($orientation->mentor_employee_id)->toBeNull()
            ->and($orientation->planned_end_on->toDateString())->toBe('2027-03-10')
            ->and($orientation->items)->toHaveCount(9)
            ->and($orientation->items->filter->isDone()->count())->toBe(4)
            ->and($orientation->items->where('category', OrientationItemCategory::General)->count())->toBe(5);

        $history = SimTraining::query()->withCount('participants')->orderBy('training_number')->get();
        expect($history->pluck('training_number')->all())->toBe(['PLT-H01', 'PLT-H02'])
            ->and($history->pluck('participants_count')->all())->toBe([10, 5])
            ->and($history->every(fn (SimTraining $t) => $t->is_history && $t->status === TrainingStatus::Completed))->toBeTrue()
            ->and($history[0]->ends_on->toDateString())->toBe('2027-01-06');

        $hours = app(TrainingHours::class)->lastTwelveMonths();
        expect($hours[hdvEmployee('PGW-016')->id])->toBe(4.0)
            ->and($hours[hdvEmployee('PGW-020')->id])->toBe(3.0)
            ->and($hours[$new->id] ?? 0.0)->toBe(0.0)
            ->and(TrainingHours::proratedTarget(20, CarbonImmutable::parse('2026-11-16'), CarbonImmutable::parse('2027-02-15')))->toBe(5.0);
    });
});

test('tabel pengembangan SDM terdaftar untuk arsip, reset, dan cadangan', function () {
    foreach (['sim_staff_requests', 'sim_applicants', 'sim_orientations', 'sim_orientation_items', 'sim_trainings', 'sim_training_participants'] as $table) {
        expect(SimTables::inDependencyOrder())->toContain($table)
            ->and(Schema::hasTable($table))->toBeTrue();
    }
});

test('bukti praktik rekrutmen: lembar ABK kurang 2 → permintaan tenaga → seleksi → PLM-0001 & PLM-0004 jadi pegawai baru', function () {
    $analysis = hdvFinalWorkload($this->ws);

    $request = asSimRole($this->ws, SimRole::HrOfficer, function () use ($analysis) {
        $save = app(SaveStaffRequest::class);
        $defaults = $save->defaultsFromWorkload($analysis);

        expect($defaults['quantity'])->toBe(2)
            ->and($defaults['unit'])->toBe(simUnit('RM')->id)
            ->and($defaults['position'])->toBe('Perekam Medis Pelaksana')
            ->and($defaults['education_level'])->toBe('d3')
            ->and($defaults['test_weight'])->toBe(40.0)
            ->and($defaults['pass_score'])->toBe(70.0)
            ->and($defaults['reason'])->toContain('ABK-0001', 'kebutuhan 5 orang', 'tersedia 3 orang', 'usulan +2 orang');

        $request = $save->handle($defaults);
        expect($request->request_number)->toBe('PTK-0001')
            ->and($request->status)->toBe(StaffRequestStatus::Draft)
            ->and($request->interview_weight)->toBe(60.0)
            ->and($request->requirements['str_required'])->toBeTrue()
            ->and($request->requirements['education_fields'])->toBe(['Rekam Medis dan Informasi Kesehatan', 'Manajemen Informasi Kesehatan'])
            ->and($request->sim_job_description_id)->toBeNull()
            ->and(fn () => $save->handle($defaults))->toThrow(BusinessRuleException::class, 'sudah dipakai permintaan tenaga PTK-0001')
            ->and(fn () => $save->handle(['quantity' => 3] + $defaults, $request))->toThrow(BusinessRuleException::class, 'paling banyak sesuai usulan')
            ->and(fn () => app(SubmitStaffRequest::class)->handle($request))->toThrow(BusinessRuleException::class, 'Susun dan setujui uraian jabatan Perekam Medis Pelaksana');

        return $request;
    });

    hdvApprovedJob($this->ws);
    $request = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitStaffRequest::class)->handle($request));
    expect($request->status)->toBe(StaffRequestStatus::Submitted)->and($request->sim_job_description_id)->not->toBeNull();

    $request = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideStaffRequest::class)->approve($request, 'Sesuai hasil ABK.'));
    expect($request->status)->toBe(StaffRequestStatus::Open);

    inWorkspace($this->ws, function () use ($request) {
        $applicants = $request->applicants()->get();
        expect($applicants->pluck('applicant_code')->all())->toBe(['PLM-0001', 'PLM-0002', 'PLM-0003', 'PLM-0004', 'PLM-0005', 'PLM-0006'])
            ->and($applicants->every(fn (SimApplicant $a) => $a->admin_status === ApplicantAdminStatus::Pending))->toBeTrue()
            ->and(hdvApplicant('PLM-0003')->test_score)->toBe(92.0)
            ->and(hdvApplicant('PLM-0004')->education_level)->toBe(EducationLevel::Diploma4)
            ->and(hdvApplicant('PLM-0001')->interview_brief)->toContain('Nilai rujukan lembar kasus: 85');

        // Jebakan ineligible_applicant: PLM-0003 tanpa STR, PLM-0005 ijazah keperawatan + STR perawat.
        $screening = app(ApplicantScreening::class);
        expect($screening->unmet($screening->checks(hdvApplicant('PLM-0003'), $request)))->toBe(['STR perekam medis'])
            ->and($screening->unmet($screening->checks(hdvApplicant('PLM-0005'), $request)))->toBe(['Bidang pendidikan', 'STR perekam medis'])
            ->and($screening->allMet($screening->checks(hdvApplicant('PLM-0004'), $request)))->toBeTrue();
    });

    asSimRole($this->ws, SimRole::HrOfficer, function () {
        expect(fn () => app(ScreenApplicant::class)->handle(hdvApplicant('PLM-0003'), true))->toThrow(BusinessRuleException::class, 'STR perekam medis')
            ->and(fn () => app(ScreenApplicant::class)->handle(hdvApplicant('PLM-0001'), false))->toThrow(BusinessRuleException::class, 'Semua syarat administrasi terpenuhi');
    });
    asSimRole($this->ws, SimRole::UnitHead, fn () => expect(fn () => app(ScoreInterview::class)->handle(hdvApplicant('PLM-0001'), 85))
        ->toThrow(BusinessRuleException::class, 'belum lolos seleksi administrasi'));

    hdvRunSelection($this->ws);

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($request) {
        expect(fn () => app(SubmitSelectionResult::class)->handle($request, '2027-03-18'))->toThrow(BusinessRuleException::class, 'paling lambat 30 hari')
            ->and(fn () => app(SubmitSelectionResult::class)->handle($request, '2027-02-14'))->toThrow(BusinessRuleException::class, 'paling cepat hari ini');

        $request = app(SubmitSelectionResult::class)->handle($request, '2027-03-01');
        expect($request->status)->toBe(StaffRequestStatus::ResultSubmitted)
            ->and(fn () => app(ScoreInterview::class)->handle(hdvApplicant('PLM-0002'), 90))->toThrow(AuthorizationException::class);
    });

    inWorkspace($this->ws, function () {
        $frozen = SimApplicant::query()->get()->keyBy('applicant_code');
        expect($frozen->map(fn (SimApplicant $a) => $a->final_score)->all())->toBe([
            'PLM-0001' => 83.8, 'PLM-0002' => 76.8, 'PLM-0003' => null, 'PLM-0004' => 81.2, 'PLM-0005' => null, 'PLM-0006' => 69.2,
        ])->and($frozen->map(fn (SimApplicant $a) => $a->decision)->all())->toBe([
            'PLM-0001' => ApplicantDecision::Accepted, 'PLM-0002' => ApplicantDecision::Reserve, 'PLM-0003' => ApplicantDecision::NotAccepted,
            'PLM-0004' => ApplicantDecision::Accepted, 'PLM-0005' => ApplicantDecision::NotAccepted, 'PLM-0006' => ApplicantDecision::NotAccepted,
        ])->and($frozen->map(fn (SimApplicant $a) => $a->rank)->filter()->all())->toBe(['PLM-0001' => 1, 'PLM-0002' => 3, 'PLM-0004' => 2]);
    });

    asSimRole($this->ws, SimRole::Executive, fn () => app(DecideSelectionResult::class)->approve($request));

    inWorkspace($this->ws, function () use ($request) {
        $request->refresh();
        $anisa = hdvEmployee('PGW-030');
        $dani = hdvEmployee('PGW-031');

        expect($request->status)->toBe(StaffRequestStatus::Completed)
            ->and($anisa->name)->toBe('Anisa Rahmawati (fiktif)')
            ->and($dani->name)->toBe('Dani Kurniawan (fiktif)')
            ->and(hdvApplicant('PLM-0001')->sim_employee_id)->toBe($anisa->id)
            ->and($anisa->applicant->applicant_code)->toBe('PLM-0001')
            ->and($anisa->serviceUnit->code)->toBe('RM')
            ->and($anisa->profession)->toBe('Perekam medis')
            ->and($anisa->position)->toBe('Perekam Medis Pelaksana')
            ->and($anisa->employment_type)->toBe(EmploymentType::Contract)
            ->and($anisa->started_on->toDateString())->toBe('2027-03-01')
            ->and($anisa->costCenter->code)->toBe('PB-09')
            ->and((float) $anisa->overtime_rate)->toBe(30000.0)
            ->and($anisa->is_active)->toBeTrue();

        $documents = $anisa->documents->keyBy(fn (SimEmployeeDocument $d) => $d->type->value);
        expect($documents->keys()->sort()->values()->all())->toBe(['contract', 'diploma', 'str'])
            ->and($documents['diploma']->verification_status)->toBe(VerificationStatus::Pending)
            ->and($documents['diploma']->name)->toBe('Ijazah D3 Rekam Medis dan Informasi Kesehatan')
            ->and($documents['str']->verification_status)->toBe(VerificationStatus::Pending)
            ->and($documents['contract']->verification_status)->toBe(VerificationStatus::Verified)
            ->and($documents['contract']->expires_on->toDateString())->toBe('2028-02-29');

        $orientation = $anisa->orientations()->with('items')->sole();
        expect($orientation->orientation_number)->toBe('ORT-0002')
            ->and($orientation->starts_on->toDateString())->toBe('2027-03-01')
            ->and($orientation->items)->toHaveCount(9)
            ->and($orientation->items->filter->isDone())->toBeEmpty()
            ->and($dani->orientations()->value('orientation_number'))->toBe('ORT-0003')
            ->and(app(StaffCounter::class)->available(simUnit('RM')->id, 'Perekam medis'))->toBe(3) // belum mulai kerja
            ->and(Activity::query()->where('event', 'selection_result_approved')->value('description'))->toContain('PGW-030 (PLM-0001)', 'PGW-031 (PLM-0004)');
    });

    $this->travelTo(CarbonImmutable::parse('2027-03-01 08:00'));
    expect(inWorkspace($this->ws, fn () => app(StaffCounter::class)->available(simUnit('RM')->id, 'Perekam medis')))->toBe(5);
});

test('rekrutmen: permintaan manual wajib beralasan, ABK harus final, penolakan & pengembalian hasil beralasan', function () {
    asSimRole($this->ws, SimRole::HrOfficer, function () {
        $save = app(SaveStaffRequest::class);
        $manual = $save->defaults('Perawat', simUnit('IGD')->id);

        expect($manual['position'])->toBe('Perawat Pelaksana IGD')
            ->and($manual['min_experience_years'])->toBe(1)
            ->and(fn () => $save->handle($manual + ['quantity' => 1]))->toThrow(BusinessRuleException::class, 'Tulis alasan permintaan tenaga tanpa lembar ABK')
            ->and(fn () => $save->handle(['quantity' => 1.5, 'reason' => 'Mengganti perawat yang pindah (fiktif).'] + $manual))->toThrow(BusinessRuleException::class, 'bilangan bulat');

        $draft = app(SaveWorkloadAnalysis::class)->handle(WorkloadCase::for($this->ws)->formData());
        expect(fn () => $save->defaultsFromWorkload($draft))->toThrow(BusinessRuleException::class, 'belum final');

        $request = $save->handle(['quantity' => 1, 'reason' => 'Mengganti perawat yang pindah (fiktif).'] + $manual);
        expect($request->sim_job_description_id)->not->toBeNull() // UJ-0001 Perawat Pelaksana IGD sudah disetujui
            ->and($request->requirements['education_fields'])->toBe(['Keperawatan', 'Ners']);

        app(SubmitStaffRequest::class)->handle($request);
    });

    $request = inWorkspace($this->ws, fn () => SimStaffRequest::query()->sole());

    asSimRole($this->ws, SimRole::HrOfficer, fn () => expect(fn () => app(DecideStaffRequest::class)->approve($request))->toThrow(AuthorizationException::class));
    asSimRole($this->ws, SimRole::Executive, function () use ($request) {
        expect(fn () => app(DecideStaffRequest::class)->reject($request, ''))->toThrow(BusinessRuleException::class, 'alasan penolakan')
            ->and(fn () => app(SaveStaffRequest::class)->handle([]))->toThrow(AuthorizationException::class);

        $rejected = app(DecideStaffRequest::class)->reject($request, 'Anggaran tenaga tahun ini sudah penuh (fiktif).');
        expect($rejected->status)->toBe(StaffRequestStatus::Rejected)
            ->and(SimApplicant::query()->count())->toBe(0) // lamaran hanya masuk bila disetujui
            ->and(fn () => app(DecideStaffRequest::class)->approve($rejected))->toThrow(BusinessRuleException::class, 'keputusan tidak diubah lagi');
    });

    asSimRole($this->ws, SimRole::HrOfficer, fn () => expect(fn () => app(CancelStaffRequest::class)->handle($request, 'Tidak jadi dibutuhkan.'))
        ->toThrow(BusinessRuleException::class, 'tidak bisa dibatalkan'));
});

test('rekrutmen: hasil seleksi butuh semua lamaran diputuskan dan diwawancarai, bisa dikembalikan Pimpinan', function () {
    $request = hdvOpenRequest($this->ws);

    asSimRole($this->ws, SimRole::HrOfficer, fn () => expect(fn () => app(SubmitSelectionResult::class)->handle($request, '2027-03-01'))
        ->toThrow(BusinessRuleException::class, 'Seleksi administrasi belum diputuskan untuk: PLM-0001, PLM-0002'));

    asSimRole($this->ws, SimRole::HrOfficer, function () {
        // Lolos padahal STR belum ada: tidak diblokir bila beralasan (dinilai lewat kunci jawaban).
        $citra = app(ScreenApplicant::class)->handle(hdvApplicant('PLM-0003'), true, 'STR akan terbit sebelum mulai kerja (fiktif).');
        expect($citra->admin_status)->toBe(ApplicantAdminStatus::Passed)
            ->and(collect($citra->admin_checks)->firstWhere('key', 'str')['ok'])->toBeFalse();

        foreach (['PLM-0001', 'PLM-0002', 'PLM-0004', 'PLM-0006'] as $code) {
            app(ScreenApplicant::class)->handle(hdvApplicant($code), true);
        }
        app(ScreenApplicant::class)->handle(hdvApplicant('PLM-0005'), false);
    });

    asSimRole($this->ws, SimRole::HrOfficer, fn () => expect(fn () => app(SubmitSelectionResult::class)->handle($request, '2027-03-01'))
        ->toThrow(BusinessRuleException::class, 'Nilai wawancara belum diisi Kepala Unit untuk: PLM-0001, PLM-0002, PLM-0003'));

    asSimRole($this->ws, SimRole::UnitHead, function () {
        expect(fn () => app(ScoreInterview::class)->handle(hdvApplicant('PLM-0001'), 101))->toThrow(BusinessRuleException::class, '0 sampai 100');
        foreach (['PLM-0001' => 85, 'PLM-0002' => 78, 'PLM-0003' => 88, 'PLM-0004' => 82, 'PLM-0006' => 70] as $code => $score) {
            app(ScoreInterview::class)->handle(hdvApplicant($code), $score);
        }
    });

    $request = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitSelectionResult::class)->handle($request, '2027-02-15'));
    expect(inWorkspace($this->ws, fn () => hdvApplicant('PLM-0003')->decision))->toBe(ApplicantDecision::Accepted); // kesalahan yang dicari kunci jawaban

    asSimRole($this->ws, SimRole::Executive, function () use ($request) {
        expect(fn () => app(DecideSelectionResult::class)->reject($request, ''))->toThrow(BusinessRuleException::class, 'alasan pengembalian hasil seleksi');
        $returned = app(DecideSelectionResult::class)->reject($request, 'Pelamar PLM-0003 belum punya STR.');

        expect($returned->status)->toBe(StaffRequestStatus::Open)
            ->and($returned->start_work_on)->toBeNull()
            ->and(SimApplicant::query()->whereNotNull('final_score')->orWhereNotNull('decision')->count())->toBe(0)
            ->and(SimEmployee::query()->count())->toBe(29);
    });

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($request) {
        app(ScreenApplicant::class)->handle(hdvApplicant('PLM-0003'), false);
        app(SubmitSelectionResult::class)->handle($request->refresh(), '2027-02-15');
    });
    asSimRole($this->ws, SimRole::Executive, fn () => app(DecideSelectionResult::class)->approve($request->refresh()));

    inWorkspace($this->ws, function () {
        expect(SimEmployee::query()->where('employee_number', '>=', 'PGW-030')->orderBy('employee_number')->pluck('name')->all())->toBe(['Anisa Rahmawati (fiktif)', 'Dani Kurniawan (fiktif)'])
            ->and(app(StaffCounter::class)->available(simUnit('RM')->id, 'Perekam medis'))->toBe(5) // mulai kerja hari ini
            ->and(Activity::query()->where('event', 'selection_result_returned')->value('properties')['reason'] ?? null)->toBe('Pelamar PLM-0003 belum punya STR.');
    });
});

test('peringkat seleksi: nilai akhir sama diurutkan wawancara, pengalaman, lalu kode; di bawah nilai minimal tidak diterima', function () {
    $request = new SimStaffRequest(['quantity' => 1, 'test_weight' => 40, 'interview_weight' => 60, 'pass_score' => 70]);
    $make = fn (int $id, string $code, float $test, float $interview, int $years) => tap(new SimApplicant([
        'applicant_code' => $code, 'test_score' => $test, 'interview_score' => $interview, 'experience_years' => $years, 'admin_status' => ApplicantAdminStatus::Passed,
    ]), fn (SimApplicant $a) => $a->id = $id);

    $results = app(SelectionRanking::class)->rank($request, collect([
        $make(1, 'PLM-0010', 80, 80, 1),  // 80,00
        $make(2, 'PLM-0011', 95, 70, 3),  // 80,00, wawancara lebih rendah
        $make(3, 'PLM-0012', 80, 80, 2),  // 80,00, pengalaman lebih lama → peringkat 1
        $make(4, 'PLM-0013', 60, 60, 9),  // 60,00 < 70
    ]));

    expect(SelectionRanking::finalScore(82, 85, 40, 60))->toBe(83.8)
        ->and(array_map(fn (array $r) => $r['rank'], $results))->toBe([1 => 2, 2 => 3, 3 => 1, 4 => null])
        ->and($results[3]['decision'])->toBe(ApplicantDecision::Accepted)
        ->and($results[1]['decision'])->toBe(ApplicantDecision::Reserve)
        ->and($results[4]['decision'])->toBe(ApplicantDecision::NotAccepted)
        ->and($results[4]['reason'])->toContain('di bawah nilai minimal 70');
});

test('orientasi ORT-0001: kegiatan umum oleh Bagian SDM, kegiatan unit butuh pendamping, selesai bila semua tercentang', function () {
    $orientation = inWorkspace($this->ws, fn () => SimOrientation::query()->with('items')->sole());
    $general = $orientation->items->firstWhere('position', 5);
    $unit = $orientation->items->firstWhere('position', 6);

    asSimRole($this->ws, SimRole::UnitHead, function () use ($general, $unit, $orientation) {
        expect(fn () => app(CheckOrientationItem::class)->handle($general, true))->toThrow(BusinessRuleException::class, 'dikerjakan oleh Bagian SDM')
            ->and(fn () => app(CheckOrientationItem::class)->handle($unit, true))->toThrow(BusinessRuleException::class, 'Tunjuk pendamping orientasi dulu')
            ->and(fn () => app(AssignOrientationMentor::class)->handle($orientation, hdvEmployee('PGW-020')->id))->toThrow(BusinessRuleException::class, 'berprofesi Perawat di unit yang sama')
            ->and(fn () => app(AssignOrientationMentor::class)->handle($orientation, hdvEmployee('PGW-029')->id))->toThrow(BusinessRuleException::class, 'tidak boleh pegawai yang sedang diorientasi')
            ->and(fn () => app(CompleteOrientation::class)->complete($orientation))->toThrow(BusinessRuleException::class, 'Masih ada 5 kegiatan orientasi');

        app(AssignOrientationMentor::class)->handle($orientation, hdvEmployee('PGW-013')->id);
    });

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($general, $unit, $orientation) {
        expect(fn () => app(CheckOrientationItem::class)->handle($unit, true))->toThrow(BusinessRuleException::class, 'dikerjakan oleh Kepala Unit')
            ->and(fn () => app(AssignOrientationMentor::class)->handle($orientation, hdvEmployee('PGW-013')->id))->toThrow(BusinessRuleException::class, 'dikerjakan oleh Kepala Unit');

        app(CheckOrientationItem::class)->handle($general, true, 'Sudah mengikuti sesi sistem informasi (fiktif).');
    });

    asSimRole($this->ws, SimRole::UnitHead, function () use ($orientation) {
        foreach ($orientation->items->where('category', OrientationItemCategory::Unit) as $item) {
            app(CheckOrientationItem::class)->handle($item, true);
        }

        // Batal centang lalu centang lagi tetap tercatat di jejak.
        $last = $orientation->items->firstWhere('position', 9);
        expect(app(CheckOrientationItem::class)->handle($last, false)->done_at)->toBeNull();
        app(CheckOrientationItem::class)->handle($last, true);

        expect(fn () => app(CompleteOrientation::class)->extend($orientation, '2027-02-15', 'Perlu tambahan praktik.'))->toThrow(BusinessRuleException::class, 'sesudah hari ini')
            ->and(fn () => app(CompleteOrientation::class)->extend($orientation, '2027-03-31', ''))->toThrow(BusinessRuleException::class, 'alasan perpanjangan orientasi');

        $extended = app(CompleteOrientation::class)->extend($orientation, '2027-03-31', 'Perlu tambahan praktik triase terdampingi (fiktif).');
        expect($extended->extension_count)->toBe(1)->and($extended->planned_end_on->toDateString())->toBe('2027-03-31');

        $done = app(CompleteOrientation::class)->complete($orientation, 'Layak bekerja mandiri di IGD.');
        expect($done->status)->toBe(OrientationStatus::Completed)
            ->and($done->mentor->employee_number)->toBe('PGW-013')
            ->and(fn () => app(CheckOrientationItem::class)->handle($last, false))->toThrow(BusinessRuleException::class, 'sudah selesai');
    });

    inWorkspace($this->ws, fn () => expect(SimOrientationItem::query()->whereNotNull('done_at')->count())->toBe(9)
        ->and(Activity::query()->where('event', 'orientation_completed')->value('description'))->toContain('PGW-029', 'layak bekerja mandiri'));
});

test('kebutuhan pelatihan P-1 BTCLS → pelatihan disetujui → peserta lulus mendapat sertifikat terverifikasi dan jam pelatihan', function () {
    $needs = inWorkspace($this->ws, fn () => app(TrainingNeeds::class)->all($this->ws));

    expect($needs->map(fn (TrainingNeed $n) => $n->employee->employee_number.' '.$n->topic)->all())->toBe(['PGW-029 BTCLS', 'PGW-016 BTCLS'])
        ->and($needs[0]->reason)->toContain('Belum punya sertifikat BTCLS')
        ->and($needs[1]->reason)->toContain('berakhir 17 Mar 2027')
        ->and($needs->every(fn (TrainingNeed $n) => $n->source === TrainingNeedSource::Competency))->toBeTrue();

    $input = [
        'title' => 'Pelatihan BTCLS (simulasi)', 'kind' => 'external', 'organizer' => 'Lembaga Pelatihan Gawat Darurat (fiktif)',
        'starts_on' => '2027-02-10', 'ends_on' => '2027-02-11', 'hours' => 16, 'certificate_name' => 'Sertifikat BTCLS', 'certificate_valid_years' => 2,
        'cost' => 3000000, 'participants' => [['employee' => hdvId($this->ws, 'PGW-016')], ['employee' => hdvId($this->ws, 'PGW-029')]],
    ];

    $training = asSimRole($this->ws, SimRole::HrOfficer, function () use ($input) {
        $save = app(SaveTraining::class);
        expect(fn () => $save->handle(['participants' => [...$input['participants'], ['employee' => hdvEmployee('PGW-014')->id]]] + $input))
            ->toThrow(BusinessRuleException::class, 'Bagus Prakoso (fiktif) tidak ada di daftar kebutuhan')
            ->and(fn () => $save->handle(['hours' => 16.3] + $input))->toThrow(BusinessRuleException::class, '0,5 jam')
            ->and(fn () => $save->handle(['certificate_valid_years' => null] + $input))->toThrow(BusinessRuleException::class, 'Masa berlaku sertifikat')
            ->and(fn () => $save->handle(['participants' => []] + $input))->toThrow(BusinessRuleException::class, 'paling sedikit satu peserta');

        $training = $save->handle(['participants' => [...$input['participants'], ['employee' => hdvEmployee('PGW-014')->id, 'note' => 'Penyegaran pengetahuan sebagai calon pelatih (fiktif).']]] + $input);
        $sources = $training->participants()->with('employee')->get()->mapWithKeys(fn ($p) => [$p->employee->employee_number => $p->need_source])->all();

        expect($training->training_number)->toBe('PLT-0001')
            ->and($sources)->toBe(['PGW-016' => TrainingNeedSource::Competency, 'PGW-029' => TrainingNeedSource::Competency, 'PGW-014' => TrainingNeedSource::Other]);

        // Ubah draf: PGW-014 dikeluarkan.
        $training = $save->handle($input, $training);

        return app(DecideTraining::class)->submit($training);
    });

    inWorkspace($this->ws, fn () => expect(app(TrainingNeeds::class)->all($this->ws)->every(fn (TrainingNeed $n) => $n->plannedTraining?->training_number === 'PLT-0001'))->toBeTrue());

    asSimRole($this->ws, SimRole::HrOfficer, fn () => expect(fn () => app(DecideTraining::class)->approve($training))->toThrow(AuthorizationException::class));
    $training = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideTraining::class)->approve($training));
    expect($training->status)->toBe(TrainingStatus::Approved);

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($training) {
        $participants = $training->participants()->with('employee')->get()->keyBy(fn ($p) => $p->employee->employee_number);

        expect(fn () => app(RecordTrainingResults::class)->handle($training, [$participants['PGW-016']->id => 'passed']))
            ->toThrow(BusinessRuleException::class, 'Pilih hasil pelatihan untuk Putri Anggraeni (fiktif)');

        app(RecordTrainingResults::class)->handle($training, [$participants['PGW-016']->id => 'passed', $participants['PGW-029']->id => ['result' => 'passed', 'note' => 'Lulus ujian praktik.']]);
    });

    inWorkspace($this->ws, function () use ($training) {
        $training->refresh();
        $certificates = SimEmployeeDocument::query()->where('number', 'like', 'PLT-0001/%')->orderBy('number')->get();

        expect($training->status)->toBe(TrainingStatus::Completed)
            ->and($training->participants->every(fn ($p) => $p->result === TrainingResult::Passed && $p->sim_employee_document_id !== null))->toBeTrue()
            ->and($certificates->pluck('number')->all())->toBe(['PLT-0001/01', 'PLT-0001/02'])
            ->and($certificates->every(fn (SimEmployeeDocument $d) => $d->type === EmployeeDocumentType::Certificate && $d->verification_status === VerificationStatus::Verified
                && $d->issued_on->toDateString() === '2027-02-11' && $d->expires_on->toDateString() === '2029-02-11'))->toBeTrue()
            ->and(app(EmployeeDocuments::class)->hasValid(hdvEmployee('PGW-029'), EmployeeDocumentType::Certificate, CarbonImmutable::parse('2027-03-01'), 'BTCLS'))->toBeTrue()
            ->and(app(TrainingNeeds::class)->all($this->ws))->toBeEmpty()
            // Sertifikat lama PGW-016 (berakhir 30 hari) digantikan: pengingat dokumen tinggal 3.
            ->and(app(EmployeeDocuments::class)->reminders(90)->map(fn (SimEmployeeDocument $d) => $d->employee->employee_number.' '.$d->name)->all())->not->toContain('PGW-016 Sertifikat BTCLS')
            ->and(app(TrainingHours::class)->lastTwelveMonths()[hdvEmployee('PGW-016')->id])->toBe(20.0)
            ->and(app(TrainingHours::class)->lastTwelveMonths()[hdvEmployee('PGW-029')->id])->toBe(16.0);
    });
});

test('pelatihan: hasil dicatat setelah selesai, penolakan & pembatalan beralasan, hanya Bagian SDM yang menyusun', function () {
    $input = [
        'title' => 'Pelatihan BTCLS (simulasi)', 'kind' => 'internal', 'organizer' => 'Diklat RSU Sehat Bersama (fiktif)',
        'starts_on' => '2027-02-20', 'ends_on' => '2027-02-21', 'hours' => 16, 'certificate_name' => 'Sertifikat BTCLS', 'certificate_valid_years' => 2,
        'participants' => [['employee' => hdvId($this->ws, 'PGW-029')]],
    ];

    asSimRole($this->ws, SimRole::UnitHead, fn () => expect(fn () => app(SaveTraining::class)->handle($input))->toThrow(AuthorizationException::class));

    $training = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecideTraining::class)->submit(app(SaveTraining::class)->handle($input)));
    asSimRole($this->ws, SimRole::Executive, function () use ($training) {
        expect(fn () => app(DecideTraining::class)->reject($training, 'x'))->toThrow(BusinessRuleException::class, 'alasan penolakan');
        app(DecideTraining::class)->approve($training);
    });

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($training) {
        $participant = $training->participants()->sole();
        expect(fn () => app(RecordTrainingResults::class)->handle($training->refresh(), [$participant->id => 'passed']))->toThrow(BusinessRuleException::class, 'setelah pelatihan selesai (21 Feb 2027)');

        $cancelled = app(DecideTraining::class)->cancel($training, 'Narasumber berhalangan (fiktif).');
        expect($cancelled->status)->toBe(TrainingStatus::Cancelled)
            ->and(fn () => app(DecideTraining::class)->cancel($cancelled, 'Batal lagi.'))->toThrow(BusinessRuleException::class, 'tidak bisa dibatalkan');
    });

    // Pelatihan tidak lulus / tidak hadir tidak menghasilkan sertifikat; kebutuhan tetap ada.
    $this->travelTo(CarbonImmutable::parse('2027-02-22 09:00'));
    $second = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecideTraining::class)->submit(app(SaveTraining::class)->handle([
        'participants' => [['employee' => hdvId($this->ws, 'PGW-029')], ['employee' => hdvId($this->ws, 'PGW-016')]],
    ] + $input)));
    asSimRole($this->ws, SimRole::Executive, fn () => app(DecideTraining::class)->approve($second));
    asSimRole($this->ws, SimRole::HrOfficer, function () use ($second) {
        $ids = $second->participants()->orderBy('id')->pluck('id')->all();
        app(RecordTrainingResults::class)->handle($second, [$ids[0] => 'failed', $ids[1] => 'absent']);
    });

    inWorkspace($this->ws, fn () => expect(SimEmployeeDocument::query()->where('number', 'like', 'PLT-%')->count())->toBe(0)
        ->and(app(TrainingNeeds::class)->all($this->ws))->toHaveCount(2)
        ->and(Activity::query()->where('event', 'training_completed')->value('description'))->toContain('0 lulus, 1 tidak lulus, 1 tidak hadir'));
});

function hdvId(SimWorkspace $ws, string $number): int
{
    return inWorkspace($ws, fn () => hdvEmployee($number)->id);
}
