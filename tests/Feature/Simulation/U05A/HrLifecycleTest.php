<?php

use App\Actions\Simulation\Hr\DecideCredential;
use App\Actions\Simulation\Hr\DecideEmployeeTransfer;
use App\Actions\Simulation\Hr\DecideEmploymentEnding;
use App\Actions\Simulation\Hr\DecidePerformanceReview;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Actions\Simulation\Hr\PrepareCredential;
use App\Actions\Simulation\Hr\ProcessExitChecklist;
use App\Actions\Simulation\Hr\RecommendCredential;
use App\Actions\Simulation\Hr\SaveEmployee;
use App\Actions\Simulation\Hr\SaveEmployeeTransfer;
use App\Actions\Simulation\Hr\SavePerformanceReview;
use App\Actions\Simulation\Hr\SaveShift;
use App\Actions\Simulation\Hr\SubmitCredential;
use App\Actions\Simulation\Hr\SubmitEmploymentEnding;
use App\Actions\Simulation\Hr\SubmitLeaveRequest;
use App\Actions\Simulation\Hr\VerifyEmployeeDocument;
use App\Enums\CredentialKind;
use App\Enums\CredentialStatus;
use App\Enums\EmploymentEndingStatus;
use App\Enums\HrRequestStatus;
use App\Enums\PerformanceRating;
use App\Enums\PerformanceReviewStatus;
use App\Enums\PrivilegeRecommendation;
use App\Enums\ScheduleConflict;
use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\TrainingNeedSource;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AnswerKey;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftType;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Datasets\RsuHrData;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\EmploymentChanges;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\PerformanceReviews;
use App\Simulation\Hr\ScheduleBoard;
use App\Simulation\Hr\ScheduleVacancy;
use App\Simulation\Hr\SpkState;
use App\Simulation\Hr\TrainingNeed;
use App\Simulation\Hr\TrainingNeeds;
use App\Simulation\SimTables;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05A pengembangan, backend bagian kedua (langkah 23-4): kredensial + SPK (aturan jadwal B-5), penilaian
 * kinerja (sasaran + data aplikasi), mutasi dan akhir masa kerja yang berlaku pada tanggal efektif.
 * Rancangan: docs/erd/19-u05a-pengembangan.md. Tanggal muat dikunci Senin 15 Feb 2027 09.00.
 */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-15 09:00'));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function hlcDay(int $offset): CarbonImmutable
{
    return CarbonImmutable::parse('2027-02-15')->addDays($offset);
}

function hlcEmployee(string $number): SimEmployee
{
    return SimEmployee::query()->with(['credentials', 'documents', 'orientations'])->where('employee_number', $number)->firstOrFail();
}

function hlcBoard(int $from, int $to): ScheduleBoard
{
    return ScheduleBoard::load(hlcDay($from), hlcDay($to), HrSettings::for(app(CurrentWorkspace::class)->get()));
}

function hlcAssign(SimWorkspace $ws, string $employee, string $unit, string $shift, int $day): SimShift
{
    return asSimRole($ws, SimRole::UnitHead, fn () => app(SaveShift::class)->assign([
        'employee' => hlcEmployee($employee)->id,
        'unit' => simUnit($unit)->id,
        'shift_type' => SimShiftType::query()->where('code', $shift)->firstOrFail()->id,
        'date' => hlcDay($day)->toDateString(),
    ]));
}

/**
 * Kredensial lengkap sampai SPK ditetapkan.
 */
function hlcCredential(SimWorkspace $ws, string $number): SimCredential
{
    $credential = asSimRole($ws, SimRole::HrOfficer, fn () => app(PrepareCredential::class)->handle(hlcEmployee($number)));
    asSimRole($ws, SimRole::HrOfficer, fn () => app(SubmitCredential::class)->handle($credential));
    asSimRole($ws, SimRole::UnitHead, fn () => app(RecommendCredential::class)->recommend($credential->refresh(),
        $credential->privileges()->pluck('id')->mapWithKeys(fn ($id) => [$id => ['recommendation' => 'independent']])->all()));

    return asSimRole($ws, SimRole::Executive, fn () => app(DecideCredential::class)->establish($credential->refresh()));
}

function hlcShiftsOf(string $number, ?string $status = null): array
{
    return SimShift::query()->where('sim_employee_id', hlcEmployee($number)->id)
        ->when($status !== null, fn ($q) => $q->where('status', $status))
        ->orderBy('shift_date')->get()
        ->map(fn (SimShift $shift) => $shift->shift_date->toDateString())->all();
}

describe('paket data & izin', function () {
    it('mendaftarkan tabel baru, izin, dan pengaturan paket', function () {
        foreach (['sim_credentials', 'sim_credential_privileges', 'sim_performance_reviews', 'sim_performance_goals', 'sim_employee_transfers', 'sim_employment_endings'] as $table) {
            expect(SimTables::inDependencyOrder())->toContain($table)
                ->and(Schema::hasTable($table))->toBeTrue();
        }

        expect(SimRole::HrOfficer->abilities())->toContain(SimAbility::ManageCredentials, SimAbility::FinalizePerformance, SimAbility::ManageEmploymentChanges)
            ->and(SimRole::UnitHead->abilities())->toContain(SimAbility::RecommendCredentials, SimAbility::AssessPerformance, SimAbility::ConfirmHandover)
            ->and(SimRole::Employee->abilities())->toContain(SimAbility::RespondPerformance, SimAbility::SubmitResignation)
            ->and(SimRole::Executive->abilities())->toContain(SimAbility::ApproveHrDecisions)
            ->and(SimRole::HrOfficer->abilities())->not->toContain(SimAbility::ApproveHrDecisions, SimAbility::AssessPerformance);

        $settings = HrDevelopmentSettings::for($this->ws);
        expect($settings->credentialsRequired)->toBeTrue()
            ->and($settings->credentialValidYears)->toBe(3)
            ->and($settings->privilegesFor('Perekam medis'))->toHaveCount(3)
            ->and(array_column($settings->exitChecklistFor('resignation'), 'key'))->toBe(['handover', 'return_items', 'exit_interview', 'settlement'])
            ->and(array_column($settings->exitChecklistFor('retirement'), 'key'))->toBe(['handover', 'return_items', 'settlement'])
            ->and(HrSettings::for($this->ws)->requiresCredential('Perawat'))->toBeTrue()
            ->and(HrSettings::for($this->ws)->requiresCredential('Administrasi keuangan'))->toBeFalse();
    });

    it('memuat SPK pegawai lama tanpa benturan B-5 di jadwal paket dan lembur Eko yang belum direkap', function () {
        inWorkspace($this->ws, function () {
            $licensed = SimEmployee::query()->where('is_active', true)
                ->whereIn('profession', ['Dokter umum', 'Dokter spesialis anak', 'Dokter spesialis penyakit dalam', 'Perawat', 'Perekam medis', 'Analis laboratorium', 'Radiografer', 'Apoteker', 'Tenaga teknis kefarmasian'])
                ->whereNotIn('employee_number', ['PGW-021', RsuHrData::NEW_HIRE])->count();

            $credentials = SimCredential::query()->orderBy('spk_number')->get();
            $credentialsService = app(Credentials::class);

            expect($credentials)->toHaveCount($licensed)
                ->and($credentials->first()->spk_number)->toBe('SPK-0001')
                ->and($credentials->every(fn (SimCredential $c) => $c->is_history && $c->status === CredentialStatus::Established && $c->privileges()->count() >= 2))->toBeTrue()
                ->and($credentials->every(fn (SimCredential $c) => $c->valid_from->between(hlcDay(-731), hlcDay(-365))
                    || $c->employee->employee_number === 'PGW-005'))->toBeTrue();

            $fajar = hlcEmployee('PGW-005');
            expect($credentialsService->validSpk($fajar, now())->valid_until->toDateString())->toBe('2027-04-01')
                ->and($credentialsService->state($fajar, 90))->toBe(SpkState::Expiring)
                ->and($credentialsService->state(hlcEmployee('PGW-016'), 90))->toBe(SpkState::Valid)
                ->and($credentialsService->state(hlcEmployee('PGW-021'), 90))->toBe(SpkState::None)
                ->and($credentialsService->state(hlcEmployee(RsuHrData::NEW_HIRE), 90))->toBe(SpkState::None);

            $board = hlcBoard(RsuHrData::ROSTER_FROM_DAY, RsuHrData::ROSTER_FROM_DAY + RsuHrData::ROSTER_DAYS - 1);
            $codes = $board->shiftsInRange()->flatMap(fn (SimShift $shift) => array_keys($board->conflictsOf($shift)))->unique()->all();
            expect($codes)->not->toContain(ScheduleConflict::Credential->value);

            $overtime = SimOvertimeRequest::query()->where('overtime_number', 'LB-0005')->sole();
            expect($overtime->employee->employee_number)->toBe('PGW-020')
                ->and($overtime->status)->toBe(HrRequestStatus::Approved)
                ->and($overtime->sim_overtime_recap_id)->toBeNull();
        });
    });
});

describe('kredensial & SPK (aturan jadwal B-5)', function () {
    it('PGW-021: KR-1 gagal sampai SIP diverifikasi, B-5 menolak jadwal tanpa SPK, lalu SPK ditetapkan Pimpinan', function () {
        expect(fn () => asSimRole($this->ws, SimRole::Employee, fn () => app(PrepareCredential::class)->handle(1)))->toThrow(AuthorizationException::class);

        $credential = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(PrepareCredential::class)->handle(hlcEmployee('PGW-021')));
        $count = inWorkspace($this->ws, fn () => SimCredential::query()->count());

        expect($credential->credential_number)->toBe(sprintf('KRD-%04d', $count))
            ->and($credential->kind)->toBe(CredentialKind::Initial)
            ->and($credential->status)->toBe(CredentialStatus::Draft)
            ->and($credential->privileges()->pluck('privilege')->all())->toHaveCount(3)
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(PrepareCredential::class)->handle(hlcEmployee('PGW-021'))))
            ->toThrow(BusinessRuleException::class, 'masih punya berkas kredensial')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitCredential::class)->handle($credential)))
            ->toThrow(BusinessRuleException::class, 'KR-1');

        asSimRole($this->ws, SimRole::HrOfficer, function () {
            $sip = SimEmployeeDocument::query()->where('sim_employee_id', hlcEmployee('PGW-021')->id)->where('type', 'sip')->sole();
            app(VerifyEmployeeDocument::class)->verify($sip);
        });

        // SIP sudah sah, tetapi belum ada SPK → B-5.
        expect(fn () => hlcAssign($this->ws, 'PGW-021', 'RM', 'P', 1))->toThrow(BusinessRuleException::class, 'B-5');

        $submitted = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitCredential::class)->handle($credential));
        expect($submitted->status)->toBe(CredentialStatus::Submitted)
            ->and(collect($submitted->checks)->pluck('passed', 'code')->all())->toBe(['KR-1' => true, 'KR-2' => true]);

        $ids = $submitted->privileges()->pluck('id');
        $recommend = fn (array $items) => asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecommendCredential::class)->recommend($submitted->refresh(), $items));

        expect(fn () => $recommend([$ids[0] => 'independent']))->toThrow(BusinessRuleException::class, 'Pilih rekomendasi')
            ->and(fn () => $recommend($ids->mapWithKeys(fn ($id) => [$id => 'not_granted'])->all()))->toThrow(BusinessRuleException::class, 'Paling sedikit satu')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(RecommendCredential::class)->recommend($submitted, [])))->toThrow(AuthorizationException::class);

        $recommended = $recommend([
            $ids[0] => ['recommendation' => 'independent'],
            $ids[1] => ['recommendation' => 'supervised', 'note' => 'Didampingi petugas pengodean senior 3 bulan (simulasi).'],
            $ids[2] => ['recommendation' => 'not_granted', 'note' => 'Belum pernah menangani pelepasan informasi.'],
        ]);
        expect($recommended->status)->toBe(CredentialStatus::Recommended)
            ->and($recommended->privileges->pluck('recommendation')->all())->toBe([PrivilegeRecommendation::Independent, PrivilegeRecommendation::Supervised, PrivilegeRecommendation::NotGranted])
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecideCredential::class)->establish($recommended)))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(DecideCredential::class)->reject($recommended, '')))->toThrow(BusinessRuleException::class, 'alasan');

        $spk = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideCredential::class)->establish($recommended));
        expect($spk->status)->toBe(CredentialStatus::Established)
            ->and($spk->spk_number)->toBe(sprintf('SPK-%04d', $count))
            ->and($spk->valid_from->toDateString())->toBe('2027-02-15')
            ->and($spk->valid_until->toDateString())->toBe('2030-02-14');

        $shift = hlcAssign($this->ws, 'PGW-021', 'RM', 'P', 1);
        expect($shift->status)->toBe(ShiftStatus::Assigned)
            ->and(inWorkspace($this->ws, fn () => app(Credentials::class)->state(hlcEmployee('PGW-021'), 90)))->toBe(SpkState::Valid);
    });

    it('KR-2 gagal selama orientasi berjalan; SPK yang masih lama berlaku tidak bisa direkredensial', function () {
        $credential = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(PrepareCredential::class)->handle(hlcEmployee(RsuHrData::NEW_HIRE)));

        expect(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitCredential::class)->handle($credential)))
            ->toThrow(BusinessRuleException::class, 'KR-2 Orientasi ORT-0001 masih berjalan')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(PrepareCredential::class)->handle(hlcEmployee('PGW-016'))))
            ->toThrow(BusinessRuleException::class, 'masih berlaku sampai')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(PrepareCredential::class)->handle(hlcEmployee('PGW-009'))))
            ->toThrow(BusinessRuleException::class, 'tidak wajib kredensial');
    });

    it('rekredensial dr. Fajar: SPK baru berlaku 3 tahun dan SPK lama digantikan mulai hari penetapan', function () {
        $old = inWorkspace($this->ws, fn () => app(Credentials::class)->validSpk(hlcEmployee('PGW-005'), now()));
        $new = hlcCredential($this->ws, 'PGW-005');

        inWorkspace($this->ws, function () use ($old, $new) {
            $old->refresh();
            $fajar = hlcEmployee('PGW-005');

            expect($new->kind)->toBe(CredentialKind::Recredential)
                ->and($old->status)->toBe(CredentialStatus::Superseded)
                ->and($old->superseded_on->toDateString())->toBe('2027-02-15')
                ->and($old->effectiveUntil()->toDateString())->toBe('2027-02-14')
                ->and($old->isValidOn(hlcDay(0)))->toBeFalse()
                ->and(app(Credentials::class)->validSpk($fajar, now())->id)->toBe($new->id)
                ->and(app(Credentials::class)->validSpk($fajar, hlcDay(-1))->id)->toBe($old->id)
                ->and(app(Credentials::class)->state($fajar, 90))->toBe(SpkState::Valid);
        });

        $row = collect((new AnswerKey($this->ws->refresh()))->checks())->firstWhere('key', 'u05a.recredential');
        expect($row['status'])->toBe('match')
            ->and($row['actual'])->toContain($new->spk_number)
            ->and($row['actual'])->toContain($old->spk_number.' digantikan');
    });

    it('B-5 menandai penugasan lama sesudah SPK berakhir dan calon pengganti hanya yang ber-SPK', function () {
        inWorkspace($this->ws, function () {
            $teguh = hlcEmployee('PGW-016');
            $teguh->credentials->first()->update(['valid_until' => hlcDay(3)->toDateString()]);

            $shift = SimShift::query()->where('sim_employee_id', $teguh->id)->whereDate('shift_date', '>', hlcDay(3)->toDateString())
                ->where('status', ShiftStatus::Assigned->value)->orderBy('shift_date')->firstOrFail();
            $board = hlcBoard(0, 13);

            expect($board->conflictsOf($shift))->toHaveKey('B-5')
                ->and($board->conflictsOf($shift)['B-5'])->toContain('SPK')
                ->and(collect($board->vacancies())->contains(fn (ScheduleVacancy $v) => $v->conflicted->contains('id', $shift->id)))->toBeTrue()
                ->and($board->candidates($shift)->pluck('employee_number'))->not->toContain(RsuHrData::NEW_HIRE, 'PGW-016')
                ->and($board->candidates($shift)->pluck('employee_number'))->not->toBeEmpty();
        });
    });
});

describe('penilaian kinerja', function () {
    it('Kepala Unit menilai Teguh dari uraian jabatan UJ-0001; nilai dibekukan saat diajukan, pegawai keberatan, Bagian SDM menetapkan', function () {
        [$start, $end, $goals] = inWorkspace($this->ws, function () {
            $teguh = hlcEmployee('PGW-016');
            $settings = HrDevelopmentSettings::for(app(CurrentWorkspace::class)->get());

            return [...app(PerformanceReviews::class)->defaultPeriod($teguh, $settings), app(PerformanceReviews::class)->defaultGoals($teguh, $settings)];
        });

        expect($start->toDateString())->toBe('2026-11-16')
            ->and($end->toDateString())->toBe('2027-02-15')
            ->and(array_column($goals, 'description'))->toBe(['Catatan asuhan keperawatan yang lengkap.', 'Lembar serah terima shift.']);

        $data = [
            'sim_employee_id' => inWorkspace($this->ws, fn () => hlcEmployee('PGW-016')->id),
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'goals' => [
                ['description' => $goals[0]['description'], 'output_unit' => 'catatan', 'target' => 120, 'actual' => 108, 'from_job_description' => true],
                ['description' => $goals[1]['description'], 'output_unit' => 'lembar', 'target' => 60, 'actual' => null, 'from_job_description' => true],
            ],
            'development_plan' => "Komunikasi Terapeutik\n",
        ];
        $save = fn (array $override = [], ?SimPerformanceReview $review = null, SimRole $role = SimRole::UnitHead) => asSimRole($this->ws, $role,
            fn () => app(SavePerformanceReview::class)->handle($override + $data, $review));

        expect(fn () => $save([], null, SimRole::HrOfficer))->toThrow(AuthorizationException::class)
            ->and(fn () => $save(['period_end' => '2027-02-16']))->toThrow(BusinessRuleException::class, 'paling lambat hari ini')
            ->and(fn () => $save(['period_start' => '2026-02-15']))->toThrow(BusinessRuleException::class, 'paling lama 12 bulan')
            ->and(fn () => $save(['goals' => []]))->toThrow(BusinessRuleException::class, 'paling sedikit satu sasaran')
            ->and(fn () => $save(['sim_employee_id' => inWorkspace($this->ws, fn () => hlcEmployee('PGW-008')->id)]))->toThrow(BusinessRuleException::class, 'Analisis Jabatan');

        $review = $save();
        expect($review->review_number)->toBe('PKP-0001')
            ->and($review->status)->toBe(PerformanceReviewStatus::Draft)
            ->and($review->jobDescription->job_number)->toBe('UJ-0001')
            ->and($review->developmentTopics())->toBe(['Komunikasi Terapeutik'])
            ->and(fn () => $save())->toThrow(BusinessRuleException::class, 'masih punya penilaian PKP-0001')
            ->and(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(SavePerformanceReview::class)->submit($review)))
            ->toThrow(BusinessRuleException::class, 'Isi realisasi sasaran');

        $data['goals'][1]['actual'] = 60;
        $review = $save(['goals' => $data['goals']], $review);
        $submitted = asSimRole($this->ws, SimRole::UnitHead, fn () => app(SavePerformanceReview::class)->submit($review));
        // Angka komponen disimpan sebagai JSON (100.0 terbaca 100), jadi dibandingkan sebagai float.
        $components = collect($submitted->components)->keyBy('code');
        $score = fn (string $code) => (float) $components[$code]['score'];

        expect($submitted->status)->toBe(PerformanceReviewStatus::Submitted)
            ->and($score('S'))->toBe(95.0)
            ->and($score('L'))->toBe(80.0)
            ->and((float) $components['L']['data']['hours'])->toBe(4.0)
            ->and((float) $components['L']['data']['target'])->toBe(5.0)
            ->and($score('D'))->toBe(100.0)
            ->and($components['H']['data']['absent'])->toBe(1)
            ->and($score('H'))->toBe(round($components['H']['data']['on_time'] / $components['H']['data']['total'] * 100, 2))
            ->and($submitted->score)->toBe(round(95 * .6 + $score('H') * .2 + 80 * .1 + 100 * .1, 2))
            ->and($submitted->rating)->toBe(PerformanceRating::fromScore($submitted->score))
            ->and(fn () => $save([], $submitted))->toThrow(BusinessRuleException::class, 'tidak bisa diubah');

        $respond = fn (string $response, ?string $note = null) => asSimRole($this->ws, SimRole::Employee, fn () => app(DecidePerformanceReview::class)->respond($submitted->refresh(), $response, $note));
        expect(fn () => $respond('object'))->toThrow(BusinessRuleException::class, 'alasan')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecidePerformanceReview::class)->finalize($submitted)))->toThrow(BusinessRuleException::class, 'belum ditanggapi');

        $responded = $respond('object', 'Lembar asuhan yang belum lengkap karena aplikasi sempat tidak bisa dibuka (fiktif).');
        expect($responded->status)->toBe(PerformanceReviewStatus::Responded)
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecidePerformanceReview::class)->finalize($responded)))->toThrow(BusinessRuleException::class, 'alasan')
            ->and(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(DecidePerformanceReview::class)->finalize($responded, 'x')))->toThrow(AuthorizationException::class);

        $final = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecidePerformanceReview::class)->finalize($responded, 'Keberatan dicatat; realisasi tetap sesuai catatan unit (simulasi).'));
        expect($final->status)->toBe(PerformanceReviewStatus::Finalized)
            ->and($final->score)->toBe($submitted->score);

        // Rencana pengembangan menjadi kebutuhan pelatihan P-2.
        $needs = inWorkspace($this->ws, fn () => app(TrainingNeeds::class)->all($this->ws));
        $p2 = $needs->first(fn (TrainingNeed $need) => $need->source === TrainingNeedSource::Development);
        expect($p2)->not->toBeNull()
            ->and($p2->employee->employee_number)->toBe('PGW-016')
            ->and($p2->topic)->toBe('Komunikasi Terapeutik')
            ->and($p2->reason)->toContain('PKP-0001');
    });

    it('Bagian SDM bisa mengembalikan penilaian ke Kepala Unit dan nilai dihitung ulang saat diajukan lagi', function () {
        $review = asSimRole($this->ws, SimRole::UnitHead, fn () => app(SavePerformanceReview::class)->handle([
            'sim_employee_id' => hlcEmployee('PGW-015')->id,
            'period_start' => '2027-01-01',
            'period_end' => '2027-02-14',
            'goals' => [['description' => 'Catatan asuhan keperawatan yang lengkap.', 'target' => 80, 'actual' => 80]],
        ]));
        asSimRole($this->ws, SimRole::UnitHead, fn () => app(SavePerformanceReview::class)->submit($review));
        asSimRole($this->ws, SimRole::Employee, fn () => app(DecidePerformanceReview::class)->respond($review->refresh(), 'agree'));

        $returned = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecidePerformanceReview::class)->returnToUnit($review->refresh(), 'Periode harus tiga bulan (simulasi).'));
        expect($returned->status)->toBe(PerformanceReviewStatus::Returned)
            ->and($returned->isEditable())->toBeTrue();

        $resubmitted = asSimRole($this->ws, SimRole::UnitHead, fn () => app(SavePerformanceReview::class)->submit($returned));
        expect($resubmitted->status)->toBe(PerformanceReviewStatus::Submitted)
            ->and($resubmitted->employee_response)->toBeNull()
            ->and((float) collect($resubmitted->components)->firstWhere('code', 'S')['score'])->toBe(100.0);
    });
});

describe('mutasi', function () {
    it('rotasi Nita ke Poli Anak: shift IGD sejak tanggal efektif perlu pengganti, data pegawai berubah pada tanggal efektif', function () {
        $poli = inWorkspace($this->ws, fn () => simUnit('POLI-ANAK'));
        $data = [
            'sim_employee_id' => inWorkspace($this->ws, fn () => hlcEmployee('PGW-019')->id),
            'kind' => 'rotation',
            'to_unit_id' => $poli->id,
            'to_position' => 'Perawat Poli',
            'effective_on' => hlcDay(10)->toDateString(),
            'reason' => 'Pemerataan tenaga perawat Poli Anak (simulasi).',
        ];
        $save = fn (array $override = [], SimRole $role = SimRole::HrOfficer) => asSimRole($this->ws, $role, fn () => app(SaveEmployeeTransfer::class)->handle($override + $data));

        expect(fn () => $save([], SimRole::UnitHead))->toThrow(AuthorizationException::class)
            ->and(fn () => $save(['to_unit_id' => inWorkspace($this->ws, fn () => simUnit('IGD')->id)]))->toThrow(BusinessRuleException::class, 'unit lain')
            ->and(fn () => $save(['kind' => 'promotion', 'to_position' => 'Perawat Pelaksana IGD']))->toThrow(BusinessRuleException::class, 'berbeda dari jabatan sekarang')
            ->and(fn () => $save(['effective_on' => hlcDay(-1)->toDateString()]))->toThrow(BusinessRuleException::class, 'antara hari ini')
            ->and(fn () => $save(['reason' => '']))->toThrow(BusinessRuleException::class, 'alasan');

        $transfer = $save();
        $igdShiftsAfter = inWorkspace($this->ws, fn () => SimShift::query()->where('sim_employee_id', hlcEmployee('PGW-019')->id)
            ->where('status', ShiftStatus::Assigned->value)->whereDate('shift_date', '>=', hlcDay(10)->toDateString())->count());

        expect($transfer->transfer_number)->toBe('MPG-0001')
            ->and($transfer->status)->toBe(TransferStatus::Draft)
            ->and($transfer->fromUnit->code)->toBe('IGD')
            ->and($transfer->from_position)->toBe('Perawat Pelaksana IGD')
            ->and($transfer->to_cost_center_id)->toBe(inWorkspace($this->ws, fn () => SimCostCenter::query()->where('sim_service_unit_id', $poli->id)->value('id')))
            ->and($igdShiftsAfter)->toBe(4)
            ->and(fn () => $save())->toThrow(BusinessRuleException::class, 'masih punya mutasi MPG-0001');

        asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SaveEmployeeTransfer::class)->submit($transfer));
        expect(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecideEmployeeTransfer::class)->establish($transfer->refresh())))->toThrow(AuthorizationException::class);

        $established = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideEmployeeTransfer::class)->establish($transfer->refresh()));

        inWorkspace($this->ws, function () use ($established) {
            $released = SimShift::query()->where('sim_employee_transfer_id', $established->id)->orderBy('shift_date')->get();

            expect($established->status)->toBe(TransferStatus::Established)
                ->and($established->released_shifts)->toBe(4)
                ->and($released->every(fn (SimShift $s) => $s->status === ShiftStatus::NeedsReplacement && $s->shift_date->gte(hlcDay(10))))->toBeTrue()
                ->and($released->pluck('shift_date')->map->toDateString()->all())->toBe(['2027-02-25', '2027-02-26', '2027-02-27', '2027-02-28'])
                ->and(hlcEmployee('PGW-019')->serviceUnit->code)->toBe('IGD')
                ->and(app(EmploymentChanges::class)->applyDue())->toBe(['transfers' => 0, 'endings' => 0])
                ->and(collect(hlcBoard(10, 13)->vacancies())->contains(fn (ScheduleVacancy $v) => $v->needsReplacement->contains('id', $released->first()->id)))->toBeTrue();
        });

        $this->travelTo(CarbonImmutable::parse('2027-02-25 07:30'));

        inWorkspace($this->ws, function () use ($established, $poli) {
            expect(app(EmploymentChanges::class)->applyDue())->toBe(['transfers' => 1, 'endings' => 0]);

            $nita = hlcEmployee('PGW-019');
            expect($established->refresh()->status)->toBe(TransferStatus::Applied)
                ->and($nita->sim_service_unit_id)->toBe($poli->id)
                ->and($nita->position)->toBe('Perawat Poli')
                ->and($nita->sim_cost_center_id)->toBe($established->to_cost_center_id)
                ->and(Activity::query()->where('event', 'employee_transfer_applied')->count())->toBe(1);
        });
    });
});

describe('akhir masa kerja', function () {
    it('Eko mengundurkan diri: shift sesudah hari kerja terakhir dilepas, cuti dibatalkan, daftar periksa keluar, SKK, lalu nonaktif', function () {
        $eko = inWorkspace($this->ws, fn () => hlcEmployee('PGW-020'));
        $leave = asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitLeaveRequest::class)->handle([
            'employee' => $eko->id, 'leave_type' => 'annual', 'start_date' => hlcDay(12)->toDateString(), 'end_date' => hlcDay(12)->toDateString(), 'reason' => 'Urusan keluarga (fiktif)',
        ]));

        $data = ['sim_employee_id' => $eko->id, 'kind' => 'resignation', 'last_working_day' => hlcDay(9)->toDateString(), 'reason' => 'Melanjutkan pendidikan (fiktif).'];

        expect(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitEmploymentEnding::class)->handle($data)))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitEmploymentEnding::class)->handle(['kind' => 'retirement'] + $data)))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitEmploymentEnding::class)->handle(['last_working_day' => hlcDay(-1)->toDateString()] + $data)))->toThrow(BusinessRuleException::class, 'antara hari ini');

        $ending = asSimRole($this->ws, SimRole::Employee, fn () => app(SubmitEmploymentEnding::class)->handle($data));
        $settings = HrDevelopmentSettings::for($this->ws);

        expect($ending->ending_number)->toBe('AMK-0001')
            ->and($ending->status)->toBe(EmploymentEndingStatus::Submitted)
            ->and($ending->noticeDays())->toBe(9)
            ->and($ending->noticeDays() < $settings->resignationNoticeDays)->toBeTrue()
            ->and(array_column($ending->checklist, 'key'))->toBe(['handover', 'return_items', 'exit_interview', 'settlement'])
            ->and(inWorkspace($this->ws, fn () => Activity::query()->where('event', 'employment_ending_submitted')->sole()->properties['short_notice']))->toBeTrue()
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SaveEmployeeTransfer::class)->handle([
                'sim_employee_id' => $eko->id, 'kind' => 'adjustment', 'to_unit_id' => $eko->sim_service_unit_id, 'to_position' => 'Koordinator RM',
                'effective_on' => hlcDay(5)->toDateString(), 'reason' => 'x x x',
            ])))->toThrow(BusinessRuleException::class, 'akhir masa kerja AMK-0001');

        $established = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideEmploymentEnding::class)->establish($ending));

        inWorkspace($this->ws, function () use ($established, $leave) {
            expect($established->status)->toBe(EmploymentEndingStatus::Established)
                ->and($established->released_shifts)->toBe(count(hlcShiftsOf('PGW-020', ShiftStatus::NeedsReplacement->value)))
                ->and(SimShift::query()->where('sim_employment_ending_id', $established->id)->get()
                    ->every(fn (SimShift $s) => $s->shift_date->gt(hlcDay(9))))->toBeTrue()
                ->and($established->released_shifts)->toBeGreaterThan(0)
                ->and($established->cancelled_leaves)->toBe(1)
                ->and($leave->refresh()->status)->toBe(HrRequestStatus::Cancelled)
                ->and($leave->cancel_note)->toContain('AMK-0001')
                ->and(hlcEmployee('PGW-020')->is_active)->toBeTrue();
        });

        $complete = fn (string $key, array $data = [], SimRole $role = SimRole::HrOfficer) => asSimRole($this->ws, $role, fn () => app(ProcessExitChecklist::class)->complete($established->refresh(), $key, $data));

        expect(fn () => $complete('settlement'))->toThrow(BusinessRuleException::class, 'LB-0005')
            ->and(fn () => $complete('handover', ['handover_employee_id' => inWorkspace($this->ws, fn () => hlcEmployee('PGW-008')->id)]))->toThrow(AuthorizationException::class)
            ->and(fn () => $complete('handover', ['handover_employee_id' => inWorkspace($this->ws, fn () => hlcEmployee('PGW-016')->id)], SimRole::UnitHead))
            ->toThrow(BusinessRuleException::class, 'unit yang sama')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ProcessExitChecklist::class)->finish($established->refresh())))
            ->toThrow(BusinessRuleException::class, 'belum selesai');

        $complete('handover', ['handover_employee_id' => inWorkspace($this->ws, fn () => hlcEmployee('PGW-008')->id)], SimRole::UnitHead);
        $complete('return_items');
        $complete('exit_interview', ['note' => 'Ingin melanjutkan kuliah D4 (fiktif).']);

        asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-02'));
        $settled = $complete('settlement');

        expect($settled->leave_balance_days)->toBe(12.0)
            ->and($settled->handoverEmployee->employee_number)->toBe('PGW-008')
            ->and(collect($settled->checklist)->every(fn (array $item) => $item['done_at'] !== null))->toBeTrue()
            ->and(collect($settled->checklist)->firstWhere('key', 'settlement')['note'])->toContain('Sisa cuti tahunan 12 hari');

        $finished = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ProcessExitChecklist::class)->finish($settled));
        expect($finished->status)->toBe(EmploymentEndingStatus::Completed)
            ->and($finished->certificate_number)->toBe('SKK-0001')
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SaveEmployee::class)->handle([
                'employee_number' => 'PGW-020', 'name' => $eko->name, 'profession' => $eko->profession, 'position' => $eko->position,
                'sim_service_unit_id' => $eko->sim_service_unit_id, 'employment_type' => $eko->employment_type->value,
                'started_on' => $eko->started_on->toDateString(), 'is_active' => false,
            ], $eko)))->toThrow(BusinessRuleException::class, 'Mutasi & Akhir Masa Kerja');

        $this->travelTo(CarbonImmutable::parse('2027-02-25 08:00'));

        inWorkspace($this->ws, function () use ($finished) {
            expect(app(EmploymentChanges::class)->applyDue())->toBe(['transfers' => 0, 'endings' => 1]);

            $eko = hlcEmployee('PGW-020');
            expect($eko->is_active)->toBeFalse()
                ->and($eko->ended_on->toDateString())->toBe('2027-02-24')
                ->and($eko->end_reason)->toBe('Mengundurkan diri (AMK-0001)')
                ->and($finished->refresh()->applied_at)->not->toBeNull()
                ->and(app(EmploymentChanges::class)->applyDue())->toBe(['transfers' => 0, 'endings' => 0]);
        });
    });

    it('Pimpinan bisa menolak pengajuan akhir masa kerja dengan alasan', function () {
        $ending = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitEmploymentEnding::class)->handle([
            'sim_employee_id' => hlcEmployee('PGW-027')->id, 'kind' => 'contract_end', 'last_working_day' => hlcDay(20)->toDateString(), 'reason' => 'Kontrak berakhir (simulasi).',
        ]));

        expect(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(DecideEmploymentEnding::class)->reject($ending, '')))->toThrow(BusinessRuleException::class, 'alasan');

        $rejected = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideEmploymentEnding::class)->reject($ending, 'Kontrak diperpanjang (simulasi).'));
        expect($rejected->status)->toBe(EmploymentEndingStatus::Rejected)
            ->and(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(ProcessExitChecklist::class)->complete($rejected, 'return_items')))
            ->toThrow(BusinessRuleException::class, 'setelah akhir masa kerja ditetapkan');
    });
});
