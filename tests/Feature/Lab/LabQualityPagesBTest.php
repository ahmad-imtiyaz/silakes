<?php

use App\Enums\LabActionStatus;
use App\Enums\LabAuditItemStatus;
use App\Enums\LabSurveyStatus;
use App\Enums\MaintenanceFrequency;
use App\Grading\SemesterReport;
use App\Grading\SemesterReportExporter;
use App\Livewire\Lab\MaintenanceIndex;
use App\Livewire\Lab\Quality\AuditIndex;
use App\Livewire\Lab\Quality\AuditShow;
use App\Livewire\Lab\Quality\SurveyIndex;
use App\Livewire\Lab\Quality\SurveyRespond;
use App\Livewire\Lab\Quality\SurveyShow;
use App\Models\AcademicTerm;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use App\Models\LabSurvey;
use App\Models\MaintenancePlan;
use App\Models\User;
use Database\Seeders\LabQualitySeeder;
use Livewire\Livewire;

/*
 * Tampilan mutu lab bagian 28-3b: Audit Kelayakan, Survei Kepuasan + pengisian, beranda, pemeliharaan, laporan semester F.
 */
beforeEach(function () {
    $this->seed(LabQualitySeeder::class);
    $this->head = User::factory()->kepalaLab()->create();
    $this->laboran = User::factory()->laboran()->create();
    $this->term = AcademicTerm::query()->create(['name' => 'Genap 2026/2027', 'starts_on' => today()->subMonths(2), 'ends_on' => today()->addMonths(3), 'is_active' => true]);
});

test('audit kelayakan: susun, nilai butir, finalkan menjadi RTL, cetak Lampiran 1', function () {
    $this->actingAs($this->laboran)->get(route('admin.quality.audits'))->assertForbidden();
    $this->actingAs($this->head)->get(route('admin.quality.audits'))->assertOk()->assertSee(['Audit Kelayakan', 'Ruang dan prasarana', 'Belum ada audit kelayakan']);

    Livewire::actingAs($this->head)->test(AuditIndex::class)->call('openForm')->call('saveAudit')->assertHasNoErrors()->assertRedirect();
    $audit = LabAudit::query()->firstOrFail();
    expect($audit->items()->count())->toBe(33);

    $first = $audit->items()->orderBy('aspect')->orderBy('position')->firstOrFail();
    $page = Livewire::actingAs($this->head)->test(AuditShow::class, ['audit' => $audit])
        ->assertSee(['A1', 'Belum dinilai'])
        ->call('openItem', $first->id)->set('iStatus', 'nonconforming')->set('iEvidence', 'Ruang terisi 24 orang')->call('saveItem')
        ->assertHasErrors(['iRisk', 'iRecommendation'])
        ->set('iRisk', 'Peserta berdesakan')->set('iRecommendation', 'Batasi peserta 20 orang per sesi')->call('saveItem')->assertHasNoErrors();

    $audit->items()->whereKeyNot($first->id)->update(['status' => LabAuditItemStatus::Conforming->value, 'evidence' => 'Diperiksa']);
    $page->call('openFinalize')->set('conclusion', 'Lab layak dipakai dengan satu catatan kapasitas.')->call('finalize');
    expect($audit->refresh()->isFinal())->toBeTrue()
        ->and(LabActionPlan::query()->where('source_type', 'audit_item')->where('source_id', $first->id)->value('status'))->toBe(LabActionStatus::Open);

    $this->actingAs($this->head)->get(route('admin.quality.audit', $audit))->assertOk()->assertSee(['96,97%', 'Lihat 1 RTL'])->assertDontSee('Finalkan audit');
    $this->actingAs($this->head)->get(route('admin.quality.audit.print', $audit))->assertOk()
        ->assertSee(['Instrumen Audit Kelayakan Laboratorium', 'Batasi peserta 20 orang per sesi', 'Auditor'])->assertDontSee('DATA SIMULASI');
});

test('survei kepuasan: Kepala Lab membuka, mahasiswa mengisi anonim dari beranda, rekap + RTL + cetak', function () {
    Livewire::actingAs($this->head)->test(SurveyIndex::class)->call('openForm')->set('sAudience', 'students')->call('saveSurvey')->assertHasNoErrors()->assertRedirect();
    $survey = LabSurvey::query()->firstOrFail();
    $student = User::factory()->mahasiswa()->create(['name' => 'Ayu Mahasiswa']);
    $lecturer = User::factory()->dosen()->create();

    $this->actingAs($student)->get(route('student.home'))->assertDontSee('survei layanan lab menunggu');
    Livewire::actingAs($this->head)->test(SurveyShow::class, ['survey' => $survey])->assertSee('Pratinjau pertanyaan')->call('openSurvey');
    expect($survey->refresh()->status)->toBe(LabSurveyStatus::Open);

    $this->actingAs($student)->get(route('student.home'))->assertSee('1 survei layanan lab menunggu Anda');
    $this->actingAs($lecturer)->get(route('lecturer.home'))->assertDontSee('survei layanan lab menunggu');
    $this->actingAs($student)->get(route('student.surveys'))->assertOk()->assertSee(['Survei Layanan Lab', 'Isi survei']);

    $answers = collect($survey->scaleQuestions())->mapWithKeys(fn ($q, $i) => [$q['key'] => $i === 0 ? 2 : 5])->all();
    Livewire::actingAs($student)->test(SurveyRespond::class)->call('startFilling', $survey->id)->call('submit')->assertHasErrors();
    Livewire::actingAs($student)->test(SurveyRespond::class)->call('startFilling', $survey->id)
        ->set('answers', [...$answers, 'saran' => 'Tambah stop kontak di area komputer'])->call('submit')->assertHasNoErrors()->assertSee('Sudah diisi');
    $this->actingAs($student)->get(route('student.home'))->assertDontSee('survei layanan lab menunggu');

    $show = Livewire::actingAs($this->head)->test(SurveyShow::class, ['survey' => $survey])
        ->assertSee(['Tambah stop kontak di area komputer', 'Buat RTL'])->assertDontSee('Ayu Mahasiswa');
    $show->call('actionForQuestion', 0)->assertSet('aSource', 'survey')
        ->set('aCorrectiveAction', 'Perbaiki layanan')->set('aPicId', (string) $this->laboran->id)->call('saveActionPlan')->assertHasNoErrors();
    expect(LabActionPlan::query()->where('source_type', 'survey')->where('source_id', $survey->id)->count())->toBe(1);
    $show->call('closeSurvey');
    expect($survey->refresh()->status)->toBe(LabSurveyStatus::Closed);

    $this->actingAs($this->head)->get(route('admin.quality.survey.print', $survey))->assertOk()
        ->assertSee(['Rekap Survei Kepuasan Layanan Laboratorium', 'Perlu tindak lanjut', 'Tambah stop kontak'])->assertDontSee('Ayu Mahasiswa');
    $this->actingAs($this->laboran)->get(route('lab.home'))->assertSee('1 RTL temuan mutu ditugaskan kepada Anda');
});

test('pemeliharaan terlambat: Kepala Lab membuat RTL; beranda dan laporan semester memuat mutu lab', function () {
    $plan = MaintenancePlan::query()->create(['title' => 'Servis UPS', 'frequency' => MaintenanceFrequency::Yearly, 'next_due_on' => today()->subDays(10), 'is_active' => true]);
    $this->actingAs($this->laboran)->get(route('lab.maintenance'))->assertOk()->assertDontSee('Buat RTL');
    $this->actingAs($this->head)->get(route('admin.maintenance'))->assertOk()->assertSee('Buat RTL');

    Livewire::actingAs($this->head)->withQueryParams([])->test(MaintenanceIndex::class)
        ->call('actionForMaintenance', $plan->id)->assertSet('aSource', 'maintenance_plan')
        ->set('aCorrectiveAction', 'Jadwalkan servis UPS minggu ini')->set('aPicId', (string) $this->laboran->id)->call('saveActionPlan')->assertHasNoErrors();
    expect(LabActionPlan::query()->where('source_type', 'maintenance_plan')->where('source_id', $plan->id)->exists())->toBeTrue();
    Livewire::actingAs($this->laboran)->test(MaintenanceIndex::class)->call('actionForMaintenance', $plan->id)->assertForbidden();

    $this->actingAs($this->head)->get(route('admin.home'))->assertOk()->assertSee(['Mutu laboratorium', 'Indikator tercapai']);
    $this->actingAs($this->head)->get(route('admin.report.semester'))->assertOk()->assertSee(['F. Mutu laboratorium', 'Ketersediaan dokumen pengelolaan wajib', 'Rencana tindak lanjut']);
    $this->actingAs($this->head)->get(route('admin.report.semester.export'))->assertOk();
    $report = SemesterReport::for($this->term);
    expect(SemesterReportExporter::qualityLines($report)[1])->toContain('Indikator (Bab 9.1)')
        ->and($report->quality['actions']['total'])->toBe(1);
});
