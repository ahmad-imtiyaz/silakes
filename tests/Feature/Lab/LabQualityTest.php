<?php

use App\Actions\Lab\Quality\FinalizeLabAudit;
use App\Actions\Lab\Quality\RecordLabActionEvidence;
use App\Actions\Lab\Quality\RecordLabAuditItem;
use App\Actions\Lab\Quality\SaveControlledDocument;
use App\Actions\Lab\Quality\SaveLabActionPlan;
use App\Actions\Lab\Quality\SaveLabAudit;
use App\Actions\Lab\Quality\SaveLabSurvey;
use App\Actions\Lab\Quality\SetControlledDocumentStatus;
use App\Actions\Lab\Quality\SetLabIndicatorSnapshots;
use App\Actions\Lab\Quality\SetLabSurveyStatus;
use App\Actions\Lab\Quality\SubmitLabSurveyResponse;
use App\Actions\Lab\Quality\VerifyLabActionPlan;
use App\Actions\Lab\RecordMaintenance;
use App\Enums\AppRole;
use App\Enums\ChecklistType;
use App\Enums\ControlledDocumentState;
use App\Enums\ItemCondition;
use App\Enums\LabActionSource;
use App\Enums\LabActionStatus;
use App\Enums\MaintenanceFrequency;
use App\Enums\MeasurementOutcome;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\Quality\LabIndicatorCalculator;
use App\Lab\Quality\LabIndicatorResult;
use App\Lab\Quality\LabSurveyResults;
use App\Models\AcademicTerm;
use App\Models\ChecklistRun;
use App\Models\ChecklistTemplate;
use App\Models\ControlledDocument;
use App\Models\InventoryItem;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use App\Models\LabIndicator;
use App\Models\LabIndicatorSnapshot;
use App\Models\LogbookEntry;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\LabQualitySeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Mutu laboratorium (Langkah 28-2, docs/erd/22-mutu-lab.md). Tanggal uji 15 Apr 2027, semester uji 1 Feb – 31 Jul 2027.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(now()->setDate(2027, 4, 15)->setTime(9, 0));
    $this->seed(LabQualitySeeder::class);
    $this->head = User::factory()->kepalaLab()->create();
    $this->laboran = User::factory()->laboran()->create();
    $this->term = AcademicTerm::query()->firstOrCreate(['name' => 'Semester Uji'], ['starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
});

function lqIndicator(string $code): LabIndicator
{
    return LabIndicator::query()->where('code', $code)->firstOrFail();
}

function lqCalc(AcademicTerm $term, string $code): LabIndicatorResult
{
    return (new LabIndicatorCalculator($term->refresh()))->calculate(lqIndicator($code));
}

function lqPdf(string $name = 'dokumen.pdf'): UploadedFile
{
    return UploadedFile::fake()->create($name, 20, 'application/pdf');
}

/** Audit final dengan butir tertentu Belum (indeks butir global 0..32), sisanya Sesuai. */
function lqFinalAudit(User $head, AcademicTerm $term, array $belum): LabAudit
{
    $audit = app(SaveLabAudit::class)->handle(null, ['academic_term_id' => $term->id, 'audited_on' => '2027-04-10', 'auditor_name' => 'Auditor Internal Uji'], $head);
    foreach ($audit->items()->get()->values() as $i => $item) {
        app(RecordLabAuditItem::class)->handle($item, in_array($i, $belum, true)
            ? ['status' => 'nonconforming', 'evidence' => 'Belum ada dokumen', 'risk' => 'Prosedur tidak seragam', 'recommendation' => 'Susun dan sahkan dokumen']
            : ['status' => 'conforming', 'evidence' => 'Bukti tersedia'], null, $head);
    }

    return app(FinalizeLabAudit::class)->handle($audit->refresh(), 'Lab layak dengan beberapa catatan perbaikan.', $head);
}

test('tujuh indikator mutu lab dihitung otomatis dari data harian', function () {
    // IML-1: 8 dokumen wajib bawaan tanpa berkas → 0%; 6 diunggah, satu lewat tanggal tinjau → 5/8.
    expect(lqCalc($this->term, 'IML-1'))->numerator->toBe(0)->denominator->toBe(8)->outcome->toBe(MeasurementOutcome::NotAchieved);
    foreach (ControlledDocument::query()->orderBy('code')->take(6)->get() as $i => $doc) {
        app(SaveControlledDocument::class)->handle($doc, [...$doc->only(['code', 'title']), 'type' => $doc->type->value, 'is_required' => true,
            'effective_on' => '2027-02-01', 'review_on' => $i === 0 ? '2027-03-01' : null], lqPdf(), $this->head);
    }
    $docs = lqCalc($this->term, 'IML-1');
    expect($docs->numerator)->toBe(5)->and($docs->result)->toBe(62.5);

    // Sesi: satu terlaksana sesuai jadwal (logbook sama hari), satu terlewat, satu hari ini (belum selesai, tidak dihitung).
    $session = createPracticumSession(studentCount: 2, groupSize: 2);
    $held = $session->replicate()->fill(['starts_at' => '2027-03-10 09:00', 'ends_at' => '2027-03-10 11:00', 'status' => SessionStatus::Closed]);
    $held->save();
    $missed = $session->replicate()->fill(['starts_at' => '2027-03-17 09:00', 'ends_at' => '2027-03-17 11:00', 'status' => SessionStatus::Planned]);
    $missed->save();
    $room = Room::query()->create(['name' => 'Ruang Uji', 'capacity' => 20, 'area_m2' => 50]);
    LogbookEntry::query()->create(['practicum_session_id' => $held->id, 'room_id' => $room->id, 'started_at' => '2027-03-10 09:05', 'activity' => 'Praktikum uji']);
    expect(lqCalc($this->term, 'IML-4'))->numerator->toBe(1)->denominator->toBe(2)->result->toBe(50.0);

    // IML-2: alat layak & cukup vs alat rusak berat → 1/2.
    $unit = Unit::query()->firstOrCreate(['code' => 'U-01'], ['name' => 'Unit Uji']);
    $good = InventoryItem::query()->create(['code' => 'U01-901', 'name' => 'Komputer uji', 'unit_id' => $unit->id, 'quantity' => 5, 'condition' => ItemCondition::Good]);
    $broken = InventoryItem::query()->create(['code' => 'U01-902', 'name' => 'Printer uji', 'unit_id' => $unit->id, 'quantity' => 1, 'condition' => ItemCondition::MajorDamage]);
    $session->scenario->inventoryItems()->attach([$good->id => ['quantity_needed' => 2], $broken->id => ['quantity_needed' => 1]]);
    expect(lqCalc($this->term, 'IML-2'))->numerator->toBe(1)->denominator->toBe(2);

    // IML-3: 19 dari 20 butir kesiapan terpenuhi = 95% (tercapai), sesi terlaksana lain tanpa checklist → peringatan.
    $template = ChecklistTemplate::query()->create(['type' => ChecklistType::Readiness, 'name' => 'Kesiapan uji', 'items' => array_map(fn ($i) => "Butir {$i}", range(1, 20))]);
    ChecklistRun::query()->create(['checklist_template_id' => $template->id, 'runnable_type' => 'practicum_session', 'runnable_id' => $session->id, 'run_at' => now(),
        'results' => array_map(fn ($i) => ['item' => "Butir {$i}", 'ok' => $i !== 7, 'note' => null], range(1, 20)), 'all_ok' => false]);
    $ready = lqCalc($this->term, 'IML-3');
    expect($ready->result)->toBe(95.0)->and($ready->outcome)->toBe(MeasurementOutcome::Achieved)->and($ready->warnings)->toHaveCount(1);

    // IML-5: satu jatuh tempo terlaksana, satu lewat tempo → 50%; RTL untuk yang lewat tempo → 100%.
    $plan = MaintenancePlan::query()->create(['title' => 'Servis komputer', 'frequency' => MaintenanceFrequency::Yearly, 'next_due_on' => '2027-02-15', 'is_active' => true]);
    app(RecordMaintenance::class)->handle(['performedOn' => '2027-02-16'], $plan, $this->laboran);
    expect(MaintenanceLog::query()->first()->due_on->toDateString())->toBe('2027-02-15');
    $late = MaintenancePlan::query()->create(['title' => 'Cek jaringan', 'frequency' => MaintenanceFrequency::Quarterly, 'next_due_on' => '2027-03-01', 'is_active' => true]);
    expect(lqCalc($this->term, 'IML-5'))->numerator->toBe(1)->denominator->toBe(2);
    app(SaveLabActionPlan::class)->handle(null, ['finding' => 'Cek jaringan belum dilakukan', 'corrective_action' => 'Jadwalkan ulang dengan teknisi', 'pic_id' => $this->laboran->id, 'due_on' => '2027-04-30'], $this->head, LabActionSource::MaintenancePlan, $late->id);
    expect(lqCalc($this->term, 'IML-5')->result)->toBe(100.0);

    // IML-6: belum ada survei ditutup → 0 kali; IML-7 tanpa audit → tidak berlaku.
    expect(lqCalc($this->term, 'IML-6'))->result->toBe(0.0)->outcome->toBe(MeasurementOutcome::NotAchieved)
        ->and(lqCalc($this->term, 'IML-7')->outcome)->toBe(MeasurementOutcome::NotApplicable);

    // IML-7: audit dengan 2 butir Belum → 2 RTL tanpa PIC (0%); satu ditetapkan PIC + target → 50%.
    lqFinalAudit($this->head, $this->term, [6, 20]);
    expect(lqCalc($this->term, 'IML-7'))->numerator->toBe(0)->denominator->toBe(2);
    $rtl = LabActionPlan::query()->where('source_type', 'audit_item')->orderBy('id')->firstOrFail();
    app(SaveLabActionPlan::class)->handle($rtl, ['finding' => $rtl->finding, 'corrective_action' => $rtl->corrective_action, 'pic_id' => $this->laboran->id, 'due_on' => '2027-05-31'], $this->head);
    expect(lqCalc($this->term, 'IML-7')->result)->toBe(50.0);

    // Penetapan membekukan 7 angka; tidak bisa ditetapkan dua kali; buka penetapan wajib beralasan.
    expect(app(SetLabIndicatorSnapshots::class)->handle($this->term, $this->head))->toBe(7)
        ->and(LabIndicatorSnapshot::query()->where('academic_term_id', $this->term->id)->count())->toBe(7)
        ->and(fn () => app(SetLabIndicatorSnapshots::class)->handle($this->term, $this->head))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(SetLabIndicatorSnapshots::class)->reopen($this->term, '', $this->head))->toThrow(BusinessRuleException::class);
    app(SetLabIndicatorSnapshots::class)->reopen($this->term, 'Data logbook dilengkapi.', $this->head);
    expect(LabIndicatorSnapshot::query()->count())->toBe(0);
});

test('audit kelayakan memuat 33 butir Lampiran 1 dan butir Belum otomatis menjadi RTL', function () {
    $audit = app(SaveLabAudit::class)->handle(null, ['academic_term_id' => $this->term->id, 'audited_on' => '2027-04-10', 'auditor_name' => 'Auditor Internal Uji'], $this->head);
    expect($audit->number)->toBe('AKL-0001')->and($audit->items()->count())->toBe(33)
        ->and($audit->items()->where('aspect', 'A')->count())->toBe(6)
        ->and(fn () => app(FinalizeLabAudit::class)->handle($audit, 'Kesimpulan audit uji.', $this->head))->toThrow(BusinessRuleException::class, '33 butir');

    $first = $audit->items()->firstOrFail();
    expect(fn () => app(RecordLabAuditItem::class)->handle($first, ['status' => 'nonconforming', 'evidence' => 'Belum ada'], null, $this->head))->toThrow(ValidationException::class)
        ->and(fn () => app(SaveLabAudit::class)->handle(null, ['academic_term_id' => $this->term->id, 'audited_on' => '2027-04-10', 'auditor_name' => 'Laboran'], $this->laboran))->toThrow(AuthorizationException::class);

    $final = lqFinalAudit($this->head, $this->term, [24]);
    $rtl = LabActionPlan::query()->where('source_type', 'audit_item')->get();
    expect($final->isFinal())->toBeTrue()->and($rtl)->toHaveCount(1)
        ->and($rtl->first()->pic_id)->toBeNull()
        ->and($rtl->first()->source_label)->toContain('AKL-0002 · F1 APAR dan P3K')
        ->and($final->tally()['percent'])->toBe(96.97)
        ->and(fn () => app(SaveLabAudit::class)->handle($final, ['academic_term_id' => $this->term->id, 'audited_on' => '2027-04-10', 'auditor_name' => 'Ubah'], $this->head))->toThrow(BusinessRuleException::class);
});

test('RTL: PIC mencatat bukti, Kepala Lab memverifikasi atau mengembalikan dengan catatan', function () {
    $plan = app(SaveLabActionPlan::class)->handle(null, ['finding' => 'SOP peminjaman belum disahkan', 'risk' => 'Peminjaman tidak seragam', 'corrective_action' => 'Sahkan SOP peminjaman', 'pic_id' => $this->laboran->id, 'due_on' => '2027-04-30'], $this->head);
    expect($plan->number)->toBe('RTL-0001')->and($plan->source_type)->toBe(LabActionSource::Manual)
        ->and(fn () => app(SaveLabActionPlan::class)->handle(null, ['finding' => 'Temuan lama', 'corrective_action' => 'Tindakan', 'pic_id' => $this->laboran->id, 'due_on' => '2027-04-01'], $this->head))->toThrow(ValidationException::class);

    $other = User::factory()->laboran()->create();
    expect(fn () => app(RecordLabActionEvidence::class)->handle($plan, 'Bukti dari orang lain', null, $other))->toThrow(HttpException::class);

    app(RecordLabActionEvidence::class)->handle($plan, 'SOP disahkan 20 Apr 2027 nomor 12/LAB', UploadedFile::fake()->create('sop.pdf', 30, 'application/pdf'), $this->laboran);
    expect($plan->refresh()->status)->toBe(LabActionStatus::AwaitingVerification)->and($plan->evidence_file_path)->not->toBeNull()
        ->and(fn () => app(VerifyLabActionPlan::class)->handle($plan, false, '', $this->head))->toThrow(BusinessRuleException::class);

    app(VerifyLabActionPlan::class)->handle($plan, false, 'Lampirkan halaman pengesahan.', $this->head);
    expect($plan->refresh()->status)->toBe(LabActionStatus::Open)->and($plan->verify_note)->toContain('pengesahan');

    app(RecordLabActionEvidence::class)->handle($plan, 'Halaman pengesahan dilampirkan.', null, $this->laboran);
    app(VerifyLabActionPlan::class)->handle($plan->refresh(), true, null, $this->head);
    expect($plan->refresh()->status)->toBe(LabActionStatus::Done)->and($plan->verified_by)->toBe($this->head->id)
        ->and(fn () => app(SaveLabActionPlan::class)->handle($plan, ['finding' => 'x x x x x', 'corrective_action' => 'y y y y y', 'pic_id' => $this->laboran->id, 'due_on' => '2027-05-01'], $this->head))->toThrow(BusinessRuleException::class);
});

test('survei kepuasan: dibuka, diisi sekali oleh sasaran, ditutup, direkap anonim', function () {
    $survey = app(SaveLabSurvey::class)->handle(null, ['title' => 'Survei layanan lab semester uji', 'academic_term_id' => $this->term->id, 'audience' => 'students', 'questions' => SaveLabSurvey::defaultQuestionText()], $this->head);
    expect($survey->questions)->toHaveCount(9);

    $student = User::factory()->mahasiswa()->create();
    $lecturer = User::factory()->dosen()->create();
    $answers = ['q1' => 4, 'q2' => 5, 'q3' => 3, 'q4' => 4, 'q5' => 5, 'q6' => 4, 'q7' => 4, 'q8' => 5, 'saran' => 'Tambah stopkontak.'];
    expect(fn () => app(SubmitLabSurveyResponse::class)->handle($survey, $answers, $student, AppRole::Mahasiswa))->toThrow(BusinessRuleException::class, 'tidak menerima');

    app(SetLabSurveyStatus::class)->open($survey, $this->head);
    expect(fn () => app(SubmitLabSurveyResponse::class)->handle($survey, $answers, $lecturer, AppRole::Dosen))->toThrow(HttpException::class)
        ->and(fn () => app(SubmitLabSurveyResponse::class)->handle($survey, [...$answers, 'q3' => 9], $student, AppRole::Mahasiswa))->toThrow(ValidationException::class);

    app(SubmitLabSurveyResponse::class)->handle($survey, $answers, $student, AppRole::Mahasiswa);
    app(SubmitLabSurveyResponse::class)->handle($survey, [...$answers, 'q3' => 2, 'saran' => ''], User::factory()->mahasiswa()->create(), AppRole::Mahasiswa);
    expect(fn () => app(SubmitLabSurveyResponse::class)->handle($survey, $answers, $student, AppRole::Mahasiswa))->toThrow(BusinessRuleException::class, 'sudah mengisi');

    app(SetLabSurveyStatus::class)->close($survey, $this->head);
    $results = LabSurveyResults::for($survey->refresh());
    $q3 = collect($results['questions'])->firstWhere('key', 'q3');
    expect($results['responses'])->toBe(2)->and($q3['average'])->toBe(2.5)->and($q3['low'])->toBeTrue()
        ->and($results['comments'])->toBe([['question' => 'Saran untuk perbaikan layanan laboratorium', 'text' => 'Tambah stopkontak.']])
        ->and(lqCalc($this->term, 'IML-6'))->result->toBe(1.0)->outcome->toBe(MeasurementOutcome::Achieved);
});

test('dokumen terkendali: revisi bertambah saat berkas baru, dicabut beralasan, hanya Kepala Lab yang mengelola', function () {
    $doc = app(SaveControlledDocument::class)->handle(null, ['code' => 'DOK-LAB-101', 'title' => 'SOP Penggunaan Ruang', 'type' => 'sop', 'is_required' => false, 'effective_on' => '2027-02-01'], lqPdf('sop-r0.pdf'), $this->head);
    expect($doc->revision)->toBe(0)->and($doc->review_on->toDateString())->toBe('2028-02-01')->and($doc->stateOn())->toBe(ControlledDocumentState::Active);

    $doc = app(SaveControlledDocument::class)->handle($doc, ['code' => 'DOK-LAB-101', 'title' => 'SOP Penggunaan Ruang', 'type' => 'sop', 'effective_on' => '2027-04-01', 'change_note' => 'Jam layanan diperbarui'], lqPdf('sop-r1.pdf'), $this->head);
    expect($doc->revision)->toBe(1)->and($doc->revisions()->count())->toBe(2)->and($doc->file_name)->toBe('sop-r1.pdf')
        ->and(fn () => app(SaveControlledDocument::class)->handle(null, ['code' => 'DOK-LAB-101', 'title' => 'Kode ganda', 'type' => 'sop'], null, $this->head))->toThrow(ValidationException::class)
        ->and(fn () => app(SaveControlledDocument::class)->handle($doc, ['code' => 'DOK-LAB-101', 'title' => 'Ubah', 'type' => 'sop'], null, $this->laboran))->toThrow(AuthorizationException::class)
        ->and(fn () => app(SetControlledDocumentStatus::class)->handle($doc, true, '', $this->head))->toThrow(BusinessRuleException::class);

    app(SetControlledDocumentStatus::class)->handle($doc, true, 'Digantikan SOP terpadu.', $this->head);
    expect($doc->refresh()->stateOn())->toBe(ControlledDocumentState::Withdrawn);
});
