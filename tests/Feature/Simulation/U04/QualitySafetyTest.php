<?php

use App\Actions\Simulation\Quality\AddAuditFinding;
use App\Actions\Simulation\Quality\CloseAudit;
use App\Actions\Simulation\Quality\CloseIncident;
use App\Actions\Simulation\Quality\CreateQualityAction;
use App\Actions\Simulation\Quality\DeleteFmeaMode;
use App\Actions\Simulation\Quality\FetchAutoMeasurement;
use App\Actions\Simulation\Quality\FinalizeFmeaSheet;
use App\Actions\Simulation\Quality\FinalizeRcaSheet;
use App\Actions\Simulation\Quality\RecordAuditResult;
use App\Actions\Simulation\Quality\RecordQualityActionEvidence;
use App\Actions\Simulation\Quality\ReportAudit;
use App\Actions\Simulation\Quality\ReportIncident;
use App\Actions\Simulation\Quality\RescoreFmeaMode;
use App\Actions\Simulation\Quality\ReviewIncident;
use App\Actions\Simulation\Quality\SaveAudit;
use App\Actions\Simulation\Quality\SaveFmeaMode;
use App\Actions\Simulation\Quality\SaveFmeaSheet;
use App\Actions\Simulation\Quality\SaveRcaSheet;
use App\Actions\Simulation\Quality\SaveRisk;
use App\Actions\Simulation\Quality\VerifyQualityAction;
use App\Enums\AuditResult;
use App\Enums\AuditStatus;
use App\Enums\FmeaStatus;
use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\InvestigationKind;
use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementStatus;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\QualityPeriodType;
use App\Enums\RcaStatus;
use App\Enums\ResidualStatus;
use App\Enums\RiskLevel;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditResult;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityUnit;
use App\Models\Simulation\SimRisk;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuQualitySafetyData;
use App\Simulation\Quality\AutoIndicatorSources;
use App\Simulation\Quality\IncidentAccess;
use App\Simulation\Quality\QualityPeriod;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-04 bagian keselamatan pasien & perbaikan (langkah 27-4): insiden + RCA, audit, risiko, FMEA, tindak
 * lanjut, MUT-01/MUT-02 otomatis. Tanggal uji 15 Feb 2027 → bulan lalu = Januari 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function qsUnit(SimWorkspace $ws, string $name): int
{
    return inWorkspace($ws, fn () => SimQualityUnit::query()->where('name', $name)->value('id'));
}

function qsEmployee(SimWorkspace $ws, string $number): int
{
    return inWorkspace($ws, fn () => SimEmployee::query()->where('employee_number', $number)->value('id'));
}

function qsAction(SimWorkspace $ws, string $number): SimQualityAction
{
    return inWorkspace($ws, fn () => SimQualityAction::query()->where('action_number', $number)->firstOrFail());
}

function qsIncident(SimWorkspace $ws, string $number): SimIncident
{
    return inWorkspace($ws, fn () => SimIncident::query()->where('incident_number', $number)->firstOrFail());
}

/** Tindak lanjut baru dari satu sumber oleh peran tertentu. */
function qsCreateAction(SimWorkspace $ws, SimRole $role, QualityActionSource $type, ?int $sourceId, array $data = []): SimQualityAction
{
    return asSimRole($ws, $role, fn () => app(CreateQualityAction::class)->handle($type, $sourceId, $data + [
        'kind' => 'corrective',
        'title' => 'Tindakan perbaikan latihan',
        'unit_id' => qsUnit($ws, 'Rekam Medis dan Informasi Kesehatan'),
        'pic_id' => qsEmployee($ws, 'PGW-008'),
        'due_on' => '2027-03-01',
    ]));
}

/** Bukti (Kepala Unit) lalu penilaian efektif oleh peran penilai. */
function qsCloseAction(SimWorkspace $ws, SimQualityAction $action, SimRole $verifier = SimRole::QualityTeam): SimQualityAction
{
    asSimRole($ws, SimRole::UnitHead, fn () => app(RecordQualityActionEvidence::class)->handle($action, 'Tindakan sudah dilaksanakan dan disosialisasikan.', 'DOK-01'));

    return asSimRole($ws, $verifier, fn () => app(VerifyQualityAction::class)->handle($action->refresh(), true, 'Dicek ulang, efektif.'))->refresh();
}

test('paket memuat riwayat insiden, audit, risiko, dan tindak lanjut; nomor baru melanjutkan riwayat', function () {
    inWorkspace($this->ws, function () {
        expect(SimIncident::query()->count())->toBe(3)
            ->and(SimIncident::query()->where('incident_number', 'INS-0003')->first()->status)->toBe(IncidentStatus::Reported)
            ->and(SimIncident::query()->where('incident_number', 'INS-0003')->first()->isReviewLate())->toBeTrue()
            ->and(SimIncident::query()->where('incident_number', 'INS-0001')->first()->grade)->toBe(IncidentGrade::Blue);

        $audit = SimAudit::query()->with('findings')->firstOrFail();
        expect($audit->audit_number)->toBe('AUD-0001')
            ->and($audit->status)->toBe(AuditStatus::Reported)
            ->and(SimAuditResult::query()->count())->toBe(20)
            ->and(SimAuditResult::query()->where('result', AuditResult::Conforming->value)->count())->toBe(17) // 85%
            ->and($audit->findings->pluck('finding_number')->all())->toBe(['TMU-0001', 'TMU-0002']);

        expect(SimRisk::query()->count())->toBe(5)
            ->and(SimRisk::query()->where('risk_number', 'RSK-0002')->first()->level)->toBe(RiskLevel::VeryHigh)
            ->and(SimRisk::query()->where('risk_number', 'RSK-0005')->first()->residual_status)->toBe(ResidualStatus::Assessed);

        expect(SimQualityAction::query()->count())->toBe(6)
            ->and(SimQualityAction::query()->overdue()->pluck('action_number')->all())->toBe(['TLP-0004'])
            ->and(SimQualityAction::query()->where('action_number', 'TLP-0006')->first()->status)->toBe(QualityActionStatus::AwaitingVerification);
    });

    $incident = asSimRole($this->ws, SimRole::IncidentReporter, fn () => app(ReportIncident::class)->handle([
        'case_code' => 'kasus-u04-01', 'unit_id' => qsUnit($this->ws, 'Rawat Jalan'), 'occurred_at' => '2027-02-15 08:15',
        'incident_type' => 'knc', 'chronology' => 'Berkas dua pasien bernama mirip tertukar saat diantar ke poli.', 'immediate_action' => 'Berkas ditukar kembali sebelum pemeriksaan.',
    ]));
    expect($incident->incident_number)->toBe('INS-0004')
        ->and($incident->case_code)->toBe('KASUS-U04-01')
        ->and($incident->review_due_at->toDateTimeString())->toBe('2027-02-17 09:00:00');
});

test('MUT-01 dan MUT-02 dihitung otomatis dari menu insiden dan audit', function () {
    $january = QualityPeriod::containing(QualityPeriodType::Monthly, now()->toImmutable())->previous();

    inWorkspace($this->ws, function () use ($january) {
        $sources = app(AutoIndicatorSources::class);
        $mut01 = $sources->compute('incident_review_on_time', $january, $this->ws);
        $mut02 = $sources->compute('audit_action_on_time', $january, $this->ws);

        expect($mut01->numeratorRefs)->toBe(['INS-0002'])->and($mut01->denominatorRefs)->toBe(['INS-0002', 'INS-0003'])
            ->and($mut02->numeratorRefs)->toBe(['TLP-0003'])->and($mut02->denominatorRefs)->toBe(['TLP-0003', 'TLP-0004'])
            ->and(SimQualityIndicator::query()->where('code', 'MUT-01')->value('auto_source'))->toBe('incident_review_on_time');
    });

    $indicator = inWorkspace($this->ws, fn () => SimQualityIndicator::query()->where('code', 'MUT-01')->firstOrFail());
    $measurement = asSimRole($this->ws, SimRole::QualityTeam, fn () => app(FetchAutoMeasurement::class)->handle($indicator, $january->start->toDateString()));

    expect((float) $measurement->numerator)->toBe(1.0)->and((float) $measurement->denominator)->toBe(2.0)
        ->and($measurement->outcome)->toBe(MeasurementOutcome::NotAchieved);
});

test('bukti praktik: laporan berkas tertukar (KNC) → telaah → RCA → tindak lanjut → insiden selesai', function () {
    $ws = $this->ws;
    $case = RsuQualitySafetyData::payload()['incident_case'];

    $incident = asSimRole($ws, SimRole::IncidentReporter, fn () => app(ReportIncident::class)->handle([
        'case_code' => $case['code'], 'unit_id' => qsUnit($ws, $case['unit']), 'occurred_at' => '2027-02-15 08:15',
        'incident_type' => 'knc', 'chronology' => 'Berkas dua pasien bernama mirip tertukar saat diantar ke poli; terdeteksi saat cek identitas.', 'immediate_action' => 'Berkas ditukar kembali sebelum pemeriksaan.',
    ]));

    // Grading Biru boleh dipilih RCA ("insiden terpilih"); Kuning wajib RCA.
    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(ReviewIncident::class)->handle($incident, [
        'incident_type' => 'knc', 'impact' => 3, 'probability' => 3, 'investigation' => 'simple', 'review_note' => 'Telaah awal kasus berkas tertukar.',
    ])))->toThrow(BusinessRuleException::class, 'wajib');

    $incident = asSimRole($ws, SimRole::QualityTeam, fn () => app(ReviewIncident::class)->handle($incident, [
        'incident_type' => 'knc', 'impact' => 1, 'probability' => 3, 'investigation' => 'rca', 'review_note' => 'KNC terdeteksi sebelum pelayanan; dipilih RCA karena risiko berulang.',
    ]));
    expect($incident->grade)->toBe(IncidentGrade::Blue)
        ->and($incident->investigation)->toBe(InvestigationKind::Rca)
        ->and($incident->isReviewLate())->toBeFalse()
        ->and($incident->rca->rca_number)->toBe('RCA-0001');

    $rca = $incident->rca;
    asSimRole($ws, SimRole::QualityTeam, fn () => app(SaveRcaSheet::class)->handle($rca, [
        'team' => 'Tim Mutu, Kepala Unit Rekam Medis',
        'timeline' => [['time' => '2027-02-15 08:05', 'event' => 'Dua pasien bernama mirip terdaftar berurutan.'], ['time' => '2027-02-15 08:15', 'event' => 'Perawat mendapati tanggal lahir berbeda.'], ['time' => '', 'event' => '']],
        'causes' => [['category' => 'task', 'description' => 'Label berkas hanya nama dan No. RM.', 'evidence' => 'Contoh label sampul berkas.']],
        'whys' => ['Berkas tertukar saat diambil di rak', 'Petugas tidak membedakan nama mirip', 'Label tanpa identitas kedua dan tanpa penanda nama mirip', ''],
        'root_cause' => 'Label berkas tidak memuat identitas kedua dan penanda nama mirip.',
        'recommendation' => 'Label dua identitas + penanda nama mirip.',
    ]));
    expect($rca->refresh()->timeline)->toHaveCount(2)->and($rca->whys)->toHaveCount(3);

    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(FinalizeRcaSheet::class)->handle($rca)))
        ->toThrow(BusinessRuleException::class, 'tindak lanjut');

    $action = qsCreateAction($ws, SimRole::QualityTeam, QualityActionSource::Rca, $rca->id, ['kind' => 'preventive', 'title' => 'Label berkas memuat nama, No. RM, tanggal lahir, dan penanda nama mirip']);
    expect($action->action_number)->toBe('TLP-0007')->and($action->source_label)->toBe('RCA-0001 · INS-0004');

    asSimRole($ws, SimRole::QualityTeam, fn () => app(FinalizeRcaSheet::class)->handle($rca->refresh()));
    expect($rca->refresh()->status)->toBe(RcaStatus::Final);

    $closed = asSimRole($ws, SimRole::QualityTeam, fn () => app(CloseIncident::class)->handle($incident->refresh(), 'Ditindaklanjuti lewat RCA-0001.'));
    expect($closed->status)->toBe(IncidentStatus::Closed);

    // Insiden investigasi sederhana riwayat (INS-0002) punya hasil investigasi + tindakan → bisa diselesaikan.
    $simple = asSimRole($ws, SimRole::QualityTeam, fn () => app(CloseIncident::class)->handle(qsIncident($ws, 'INS-0002')));
    expect($simple->status)->toBe(IncidentStatus::Closed);

    // Telaah INS-0003 sekarang tercatat lewat 2 × 24 jam.
    $late = asSimRole($ws, SimRole::QualityTeam, fn () => app(ReviewIncident::class)->handle(qsIncident($ws, 'INS-0003'), [
        'incident_type' => 'kpc', 'impact' => 2, 'probability' => 2, 'investigation' => 'simple', 'review_note' => 'Kondisi potensial cedera di koridor poli.',
    ]));
    expect($late->isReviewLate())->toBeTrue()->and($late->grade)->toBe(IncidentGrade::Blue);
});

test('semua peran ruang RS boleh melapor, Pimpinan tidak; detail insiden dibatasi dan dicatat jejak', function () {
    $ws = $this->ws;
    $report = fn () => app(ReportIncident::class)->handle([
        'case_code' => 'KASUS-LAT-9', 'unit_id' => qsUnit($ws, 'Rawat Jalan'), 'occurred_at' => '2027-02-15 07:00',
        'incident_type' => 'kpc', 'chronology' => 'Kursi roda di lobi tidak terkunci saat dipakai pasien.', 'immediate_action' => 'Kursi roda dikunci dan diperiksa.',
    ]);

    $incident = asSimRole($ws, SimRole::FrontDesk, $report);
    expect(fn () => asSimRole($ws, SimRole::Executive, $report))->toThrow(AuthorizationException::class);
    expect(fn () => asSimRole($ws, SimRole::FrontDesk, fn () => app(ReportIncident::class)->handle(['case_code' => 'Budi Santoso'])))->toThrow(BusinessRuleException::class, 'kode kasus');

    expect(asSimRole($ws, SimRole::FrontDesk, fn () => IncidentAccess::canViewDetail($incident)))->toBeTrue() // pelapornya sendiri
        ->and(asSimRole($ws, SimRole::QualityTeam, fn () => IncidentAccess::canViewDetail($incident)))->toBeTrue()
        ->and(asSimRole($ws, SimRole::Executive, fn () => IncidentAccess::canViewDetail($incident)))->toBeTrue();

    $this->actingAs(User::factory()->mahasiswa()->create()); // anggota lain
    expect(asSimRole($ws, SimRole::FrontDesk, fn () => IncidentAccess::canViewDetail($incident)))->toBeFalse()
        ->and(asSimRole($ws, SimRole::UnitHead, fn () => IncidentAccess::canViewDetail($incident)))->toBeFalse()
        ->and(asSimRole($ws, SimRole::Auditor, fn () => IncidentAccess::canViewDetail($incident)))->toBeFalse();
    expect(fn () => asSimRole($ws, SimRole::FrontDesk, fn () => IncidentAccess::open($incident)))->toThrow(AuthorizationException::class);

    asSimRole($ws, SimRole::QualityTeam, fn () => IncidentAccess::open($incident));
    expect(Activity::query()->where('event', 'incident_detail_viewed')->count())->toBe(1);
});

test('tindak lanjut: bukti → tidak efektif (tenggat baru) → bukti lagi → efektif; penilai sesuai sumber', function () {
    $ws = $this->ws;
    $action = qsAction($ws, 'TLP-0002'); // insiden INS-0002, sedang dikerjakan

    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(VerifyQualityAction::class)->handle($action, true, 'Efektif.')))
        ->toThrow(BusinessRuleException::class, 'bukti');

    asSimRole($ws, SimRole::UnitHead, fn () => app(RecordQualityActionEvidence::class)->handle($action, 'Penanda dipasang di 6 brankar IGD.', 'FOTO-IGD-01'));
    $action->refresh();
    $firstEvidence = $action->completed_at;
    expect($action->status)->toBe(QualityActionStatus::AwaitingVerification);

    expect(fn () => asSimRole($ws, SimRole::Auditor, fn () => app(VerifyQualityAction::class)->handle($action, true, 'Efektif.')))
        ->toThrow(AuthorizationException::class);
    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(VerifyQualityAction::class)->handle($action, false, 'Belum ada cek shift.', '2027-02-10')))
        ->toThrow(BusinessRuleException::class, 'Tenggat baru');

    $this->travel(1)->hours();
    asSimRole($ws, SimRole::QualityTeam, fn () => app(VerifyQualityAction::class)->handle($action, false, 'Cek pengaman belum masuk serah terima shift.', '2027-03-10'));
    $action->refresh();
    expect($action->status)->toBe(QualityActionStatus::Open)
        ->and($action->due_on->toDateString())->toBe('2027-03-10')
        ->and($action->original_due_on->toDateString())->toBe('2027-02-25')
        ->and($action->evidence)->toBeNull()
        ->and($action->completed_at->equalTo($firstEvidence))->toBeTrue()
        ->and($action->events()->where('event', 'ineffective')->first()->previous_due_on->toDateString())->toBe('2027-02-25');

    $closed = qsCloseAction($ws, $action);
    expect($closed->status)->toBe(QualityActionStatus::Closed)->and($closed->closed_on->toDateString())->toBe('2027-02-15')
        ->and($closed->events()->pluck('event')->all())->toBe(['created', 'evidence', 'ineffective', 'evidence', 'effective']);

    // Indikator: hanya pengukuran tervalidasi yang tidak tercapai.
    [$draft, $failed] = inWorkspace($ws, fn () => [
        SimQualityMeasurement::query()->where('status', MeasurementStatus::Draft->value)->first(),
        SimQualityMeasurement::query()->where('status', MeasurementStatus::Validated->value)->where('outcome', MeasurementOutcome::NotAchieved->value)->first(),
    ]);
    expect(fn () => qsCreateAction($ws, SimRole::QualityTeam, QualityActionSource::Measurement, $draft->id))->toThrow(BusinessRuleException::class, 'tervalidasi');
    expect(qsCreateAction($ws, SimRole::QualityTeam, QualityActionSource::Measurement, $failed->id)->sim_quality_unit_id)->toBe(qsUnit($ws, 'Rekam Medis dan Informasi Kesehatan'));
    expect(fn () => qsCreateAction($ws, SimRole::UnitHead, QualityActionSource::Manual, null))->toThrow(AuthorizationException::class);
    expect(fn () => qsCreateAction($ws, SimRole::QualityTeam, QualityActionSource::Manual, null, ['due_on' => '2027-02-01']))->toThrow(BusinessRuleException::class, 'Tenggat');
});

test('audit: daftar periksa → temuan → laporan → tindakan diverifikasi Auditor → audit ditutup', function () {
    $ws = $this->ws;
    $audit = asSimRole($ws, SimRole::Auditor, fn () => app(SaveAudit::class)->handle(null, [
        'title' => 'Audit identifikasi pasien Poli Umum', 'unit_id' => qsUnit($ws, 'Rawat Jalan'), 'scope' => 'Kepatuhan identifikasi pasien sebelum pemeriksaan.',
        'scheduled_on' => '2027-02-15', 'criteria' => "Dua identitas ditanyakan\nGelang/kartu dicocokkan\nIdentitas di berkas sesuai", 'samples' => "Pasien 1\nPasien 2",
    ]));
    expect($audit->audit_number)->toBe('AUD-0002')->and($audit->criteria)->toHaveCount(3)->and($audit->samples)->toHaveCount(2);

    [$c1, $c2, $c3] = $audit->criteria->all();
    [$s1, $s2] = $audit->samples->all();
    $record = fn ($c, $s, $result, $evidence = null) => asSimRole($ws, SimRole::Auditor, fn () => app(RecordAuditResult::class)->handle($audit->refresh(), $c->id, $s->id, $result, $evidence));

    expect(fn () => $record($c3, $s2, 'nonconforming'))->toThrow(BusinessRuleException::class, 'bukti');
    $record($c1, $s1, 'conforming');
    expect($audit->refresh()->status)->toBe(AuditStatus::InProgress);
    expect(fn () => asSimRole($ws, SimRole::Auditor, fn () => app(ReportAudit::class)->handle($audit->refresh(), 'Kesimpulan sementara audit.')))->toThrow(BusinessRuleException::class, '5 isian');

    $record($c1, $s2, 'conforming');
    $record($c2, $s1, 'conforming');
    $record($c2, $s2, 'not_applicable');
    $record($c3, $s1, 'conforming');
    $record($c3, $s2, 'nonconforming', 'Tanggal lahir di berkas berbeda dengan kartu.');

    expect(fn () => asSimRole($ws, SimRole::Auditor, fn () => app(AddAuditFinding::class)->handle($audit->refresh(), ['category' => 'minor', 'criterion_id' => $c1->id, 'description' => 'Temuan pada butir yang sesuai.', 'recommendation' => 'Rekomendasi latihan.'])))
        ->toThrow(BusinessRuleException::class, 'Tidak sesuai');
    $finding = asSimRole($ws, SimRole::Auditor, fn () => app(AddAuditFinding::class)->handle($audit->refresh(), ['category' => 'minor', 'criterion_id' => $c3->id, 'description' => 'Identitas berkas tidak sesuai pada 1 sampel.', 'recommendation' => 'Cocokkan dua identitas saat berkas diterima poli.']));
    expect($finding->finding_number)->toBe('TMU-0003');

    asSimRole($ws, SimRole::Auditor, fn () => app(ReportAudit::class)->handle($audit->refresh(), 'Kepatuhan 4 dari 5 butir yang berlaku (80%).'));
    expect(fn () => asSimRole($ws, SimRole::Auditor, fn () => app(CloseAudit::class)->handle($audit->refresh())))->toThrow(BusinessRuleException::class, 'TMU-0003');

    $action = qsCreateAction($ws, SimRole::Auditor, QualityActionSource::Finding, $finding->id, ['unit_id' => '']);
    expect($action->sim_quality_unit_id)->toBe(qsUnit($ws, 'Rawat Jalan')); // unit bawaan dari audit

    asSimRole($ws, SimRole::UnitHead, fn () => app(RecordQualityActionEvidence::class)->handle($action, 'Poli mencocokkan dua identitas saat menerima berkas.'));
    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(VerifyQualityAction::class)->handle($action->refresh(), true, 'Efektif.')))->toThrow(AuthorizationException::class);
    asSimRole($ws, SimRole::Auditor, fn () => app(VerifyQualityAction::class)->handle($action->refresh(), true, 'Audit ulang 5 sampel: semua sesuai.'));

    expect(asSimRole($ws, SimRole::Auditor, fn () => app(CloseAudit::class)->handle($audit->refresh()))->status)->toBe(AuditStatus::Closed);
});

test('register risiko: tingkat awal & residual; residual dinilai ulang setelah mitigasi ditutup', function () {
    $ws = $this->ws;
    $data = [
        'unit_id' => qsUnit($ws, 'Rekam Medis dan Informasi Kesehatan'), 'owner_id' => qsEmployee($ws, 'PGW-008'),
        'process' => 'Pelabelan berkas', 'risk' => 'Label berkas tanpa identitas kedua', 'cause' => 'Templat label lama', 'impact_text' => 'Berkas tertukar',
        'likelihood' => 4, 'impact' => 5, 'residual_likelihood' => 2, 'residual_impact' => 5,
    ];

    $risk = asSimRole($ws, SimRole::UnitHead, fn () => app(SaveRisk::class)->handle(null, $data));
    expect($risk->risk_number)->toBe('RSK-0006')->and($risk->score)->toBe(20)->and($risk->level)->toBe(RiskLevel::VeryHigh)
        ->and($risk->residual_score)->toBe(10)->and($risk->residual_level)->toBe(RiskLevel::High)->and($risk->residual_status)->toBe(ResidualStatus::Estimated);

    expect(fn () => asSimRole($ws, SimRole::UnitHead, fn () => app(SaveRisk::class)->handle($risk, ['residual_impact' => ''] + $data)))->toThrow(BusinessRuleException::class, 'bersamaan');
    expect(fn () => asSimRole($ws, SimRole::Auditor, fn () => app(SaveRisk::class)->handle(null, $data)))->toThrow(AuthorizationException::class);

    qsCloseAction($ws, qsCreateAction($ws, SimRole::QualityTeam, QualityActionSource::Risk, $risk->id));
    $risk = asSimRole($ws, SimRole::QualityTeam, fn () => app(SaveRisk::class)->handle($risk->refresh(), ['residual_likelihood' => 1] + $data));
    expect($risk->residual_status)->toBe(ResidualStatus::Assessed)->and($risk->residual_level)->toBe(RiskLevel::Medium);
});

test('FMEA alur pelabelan: RPN, prioritas wajib tindakan sebelum final, skor ulang setelah tindakan ditutup', function () {
    $ws = $this->ws;
    $case = RsuQualitySafetyData::payload()['fmea_cases']['labeling'];

    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(SaveFmeaSheet::class)->handle(null, ['process' => $case['process'], 'steps' => $case['steps'], 'change_effective_on' => '2027-02-01'])))
        ->toThrow(BusinessRuleException::class, 'sebelum perubahan');

    $sheet = asSimRole($ws, SimRole::QualityTeam, fn () => app(SaveFmeaSheet::class)->handle(null, ['process' => $case['process'], 'scope' => $case['scope'], 'team' => $case['team'], 'steps' => $case['steps'], 'change_effective_on' => '2027-03-01', 'case_key' => 'labeling']));
    expect($sheet->fmea_number)->toBe('FMEA-0001')->and($sheet->steps)->toHaveCount(5);

    $mode = fn (array $data) => asSimRole($ws, SimRole::QualityTeam, fn () => app(SaveFmeaMode::class)->handle($sheet->refresh(), null, $data));
    expect(fn () => $mode(['process_step' => 'Langkah lain', 'failure_mode' => 'x', 'effect' => 'x', 'cause' => 'x', 'severity' => 1, 'occurrence' => 1, 'detection' => 1]))->toThrow(BusinessRuleException::class, 'langkah');

    $high = $mode(['process_step' => $case['steps'][0], 'failure_mode' => 'Label tanpa identitas kedua', 'effect' => 'Berkas tertukar', 'cause' => 'Templat label lama', 'severity' => 8, 'occurrence' => 5, 'detection' => 4]);
    $low = $mode(['process_step' => $case['steps'][1], 'failure_mode' => 'Label miring di sampul', 'effect' => 'Label sulit dibaca', 'cause' => 'Tergesa-gesa', 'severity' => 3, 'occurrence' => 2, 'detection' => 2]);
    expect($high->rpn)->toBe(160)->and($high->requiresAction())->toBeTrue()->and($low->rpn)->toBe(12)->and($low->requiresAction())->toBeFalse();

    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(FinalizeFmeaSheet::class)->handle($sheet->refresh())))->toThrow(BusinessRuleException::class, '#1 (RPN 160)');

    $action = qsCreateAction($ws, SimRole::QualityTeam, QualityActionSource::FmeaMode, $high->id, ['kind' => 'preventive', 'due_on' => '2027-02-25']);
    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(DeleteFmeaMode::class)->handle($high)))->toThrow(BusinessRuleException::class, 'tindakan');
    asSimRole($ws, SimRole::QualityTeam, fn () => app(DeleteFmeaMode::class)->handle($low));

    $final = asSimRole($ws, SimRole::QualityTeam, fn () => app(FinalizeFmeaSheet::class)->handle($sheet->refresh()));
    expect($final->status)->toBe(FmeaStatus::Final)
        ->and($action->due_on->lte($final->change_effective_on))->toBeTrue(); // tindakan sebelum perubahan berlaku

    expect(fn () => asSimRole($ws, SimRole::QualityTeam, fn () => app(RescoreFmeaMode::class)->handle($high->refresh(), 4, 2, 3)))->toThrow(BusinessRuleException::class, 'ditutup efektif');
    qsCloseAction($ws, $action);
    $rescored = asSimRole($ws, SimRole::QualityTeam, fn () => app(RescoreFmeaMode::class)->handle($high->refresh(), 4, 2, 3));
    expect($rescored->after_rpn)->toBe(24);

    expect(inWorkspace($ws, fn () => SimFmeaSheet::query()->count()))->toBe(1);
});
