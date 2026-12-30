<?php

use App\Actions\Simulation\Quality\CreateQualityAction;
use App\Actions\Simulation\Quality\FinalizeFmeaSheet;
use App\Actions\Simulation\Quality\FinalizeRcaSheet;
use App\Actions\Simulation\Quality\RecordQualityActionEvidence;
use App\Actions\Simulation\Quality\RecordQualityMeasurement;
use App\Actions\Simulation\Quality\ReportIncident;
use App\Actions\Simulation\Quality\ReviewIncident;
use App\Actions\Simulation\Quality\SaveFmeaMode;
use App\Actions\Simulation\Quality\SaveFmeaSheet;
use App\Actions\Simulation\Quality\SaveRcaSheet;
use App\Actions\Simulation\Quality\ValidateQualityMeasurement;
use App\Actions\Simulation\Quality\VerifyQualityAction;
use App\Enums\MeasurementStatus;
use App\Enums\QualityActionSource;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Grading\AnswerKeyCatalog;
use App\Grading\WorkSummary;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Models\Unit;
use App\Models\User;
use App\Scenarios\ScenarioOptions;
use App\Support\UnitCatalog;
use Database\Seeders\ReferenceCodeSeeder;
use Database\Seeders\UnitSeeder;

/*
 * U-04 kunci jawaban, jebakan, hasil kerja, dan pembukaan U-04 (langkah 27-5c). Tanggal uji 15 Feb 2027.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

/** @return array<string, string> kode dasar => status, hanya baris U-04 */
function qkStatuses(SimWorkspace $ws): array
{
    return collect((new AnswerKey($ws->refresh()))->checks())->where('unit', 'U-04')
        ->mapWithKeys(fn (array $row) => [AnswerKeyCatalog::base($row['key']) => $row['status']])->all();
}

function qkId(SimWorkspace $ws, string $model, string $column, string $value): int
{
    return inWorkspace($ws, fn () => $model::query()->where($column, $value)->value('id'));
}

test('kunci jawaban U-04 berisi delapan pemeriksaan yang berubah sesuai kerja kelompok', function () {
    expect(qkStatuses($this->ws))->toBe([
        'u04.incident_report' => 'pending',
        'u04.rca' => 'pending',
        'u04.fmea' => 'pending',
        'u04.fmea_actions' => 'pending',
        'u04.measurement_validation' => 'pending',
        'trap.upper_bound_target' => 'pending',
        'trap.zero_denominator' => 'pending',
        'u04.overdue_action' => 'pending',
    ]);

    $ws = $this->ws;
    $rmPic = qkId($ws, SimEmployee::class, 'employee_number', 'PGW-008');
    $rmUnit = qkId($ws, SimQualityUnit::class, 'name', 'Rekam Medis dan Informasi Kesehatan');

    // Laporan KASUS-U04-01 → telaah KNC (kuning, RCA wajib) → RCA final + tindakan.
    $incident = asSimRole($ws, SimRole::FrontDesk, fn () => app(ReportIncident::class)->handle([
        'case_code' => 'KASUS-U04-01', 'unit_id' => qkId($ws, SimQualityUnit::class, 'name', 'Rawat Jalan'), 'occurred_at' => '2027-02-15 08:15',
        'incident_type' => 'ktc', 'chronology' => 'Berkas dua pasien bernama mirip tertukar, diketahui saat cek identitas di poli.', 'immediate_action' => 'Berkas ditukar kembali.',
    ]));
    asSimRole($ws, SimRole::QualityTeam, function () use ($incident, $rmPic, $rmUnit) {
        app(ReviewIncident::class)->handle($incident, ['incident_type' => 'knc', 'impact' => 3, 'probability' => 4, 'investigation' => 'rca', 'review_note' => 'Belum sampai ke pasien: KNC; kejadian serupa sering.']);
        $rca = $incident->refresh()->rca;
        app(SaveRcaSheet::class)->handle($rca, [
            'timeline' => [['time' => '2027-02-15 08:10', 'event' => 'Berkas diantar']],
            'causes' => [['category' => 'task', 'description' => 'Label hanya memuat nama', 'evidence' => 'Observasi berkas']],
            'whys' => ['Berkas tertukar', 'Nama mirip'],
            'root_cause' => 'Label tidak memuat dua penanda identitas.', 'recommendation' => 'Label memuat nama, No. RM, tanggal lahir.',
        ]);
        app(CreateQualityAction::class)->handle(QualityActionSource::Rca, $rca->id, ['kind' => 'corrective', 'title' => 'Revisi format label berkas', 'unit_id' => $rmUnit, 'pic_id' => $rmPic, 'due_on' => '2027-02-25']);
        app(FinalizeRcaSheet::class)->handle($rca->refresh());
    });

    // FMEA dari kasus latihan + tindakan prioritas sebelum tanggal perubahan.
    asSimRole($ws, SimRole::QualityTeam, function () use ($rmPic, $rmUnit) {
        $sheet = app(SaveFmeaSheet::class)->handle(null, ['case_key' => 'labeling', 'process' => 'Alur pelabelan berkas rekam medis', 'steps' => "Cetak label\nTempel label", 'change_effective_on' => '2027-03-01']);
        $mode = app(SaveFmeaMode::class)->handle($sheet, null, ['process_step' => 'Cetak label', 'failure_mode' => 'Label pasien lain tercetak', 'effect' => 'Berkas tertukar', 'cause' => 'Antrean cetak tanpa nama', 'severity' => 7, 'occurrence' => 5, 'detection' => 4]);
        app(CreateQualityAction::class)->handle(QualityActionSource::FmeaMode, $mode->id, ['kind' => 'preventive', 'title' => 'Cetak label dari layar pasien', 'unit_id' => $rmUnit, 'pic_id' => $rmPic, 'due_on' => '2027-02-28']);
        app(FinalizeFmeaSheet::class)->handle($sheet->refresh());
    });

    // Jebakan INM-08: tandai lengkap lalu validasi → Tidak Berlaku. INM-06: validasi Tidak tercapai + tindak lanjut.
    asSimRole($ws, SimRole::UnitHead, fn () => app(RecordQualityMeasurement::class)->handle(SimQualityIndicator::query()->where('code', 'INM-08')->firstOrFail(), [
        'period_start' => '2027-01-01', 'numerator' => 0, 'denominator' => 0, 'data_complete' => true,
    ]));
    asSimRole($ws, SimRole::QualityTeam, function () {
        foreach (SimQualityMeasurement::query()->whereDate('period_start', '2027-01-01')->where('status', MeasurementStatus::Draft->value)->get() as $m) {
            app(ValidateQualityMeasurement::class)->handle($m);
        }
        $inm06 = SimQualityMeasurement::query()->whereHas('indicator', fn ($q) => $q->where('code', 'INM-06'))->whereDate('period_start', '2027-01-01')->firstOrFail();
        app(CreateQualityAction::class)->handle(QualityActionSource::Measurement, $inm06->id, ['kind' => 'corrective', 'title' => 'Telusuri penyebab penundaan operasi', 'pic_id' => SimEmployee::query()->where('employee_number', 'PGW-001')->value('id'), 'due_on' => '2027-03-15']);
    });

    // TLP-0004 lewat tenggat: bukti Kepala Unit → dinilai Auditor.
    asSimRole($ws, SimRole::UnitHead, fn () => app(RecordQualityActionEvidence::class)->handle(SimQualityAction::query()->where('action_number', 'TLP-0004')->firstOrFail(), 'Sosialisasi dilakukan 10 Feb 2027.'));
    asSimRole($ws, SimRole::Auditor, fn () => app(VerifyQualityAction::class)->handle(SimQualityAction::query()->where('action_number', 'TLP-0004')->firstOrFail(), true, 'Audit ulang 5 berkas lengkap.'));

    expect(qkStatuses($ws))->each->toBe('match');
});

test('jawaban keliru ditandai tidak sesuai: investigasi sederhana dan tindakan FMEA sesudah perubahan', function () {
    $ws = $this->ws;
    $incident = asSimRole($ws, SimRole::FrontDesk, fn () => app(ReportIncident::class)->handle([
        'case_code' => 'KASUS-U04-01', 'unit_id' => qkId($ws, SimQualityUnit::class, 'name', 'Rawat Jalan'), 'occurred_at' => '2027-02-15 08:15',
        'incident_type' => 'ktd', 'chronology' => 'Berkas dua pasien bernama mirip tertukar, diketahui saat cek identitas di poli.', 'immediate_action' => 'Berkas ditukar kembali.',
    ]));
    asSimRole($ws, SimRole::QualityTeam, fn () => app(ReviewIncident::class)->handle($incident, ['incident_type' => 'ktd', 'impact' => 1, 'probability' => 1, 'investigation' => 'simple', 'review_note' => 'Dianggap tidak berdampak sama sekali.']));

    asSimRole($ws, SimRole::QualityTeam, function () use ($ws) {
        $sheet = app(SaveFmeaSheet::class)->handle(null, ['case_key' => 'labeling', 'process' => 'Alur pelabelan berkas rekam medis', 'steps' => 'Cetak label', 'change_effective_on' => '2027-03-01']);
        $mode = app(SaveFmeaMode::class)->handle($sheet, null, ['process_step' => 'Cetak label', 'failure_mode' => 'Label pasien lain tercetak', 'effect' => 'Berkas tertukar', 'cause' => 'Antrean cetak tanpa nama', 'severity' => 9, 'occurrence' => 2, 'detection' => 2]);
        app(CreateQualityAction::class)->handle(QualityActionSource::FmeaMode, $mode->id, ['kind' => 'preventive', 'title' => 'Cetak label dari layar pasien', 'unit_id' => qkId($ws, SimQualityUnit::class, 'name', 'Rekam Medis dan Informasi Kesehatan'), 'pic_id' => SimEmployee::query()->where('employee_number', 'PGW-008')->value('id'), 'due_on' => '2027-03-20']);
    });

    expect(qkStatuses($ws))->toMatchArray([
        'u04.incident_report' => 'mismatch',
        'u04.rca' => 'mismatch',
        'u04.fmea_actions' => 'mismatch',
    ]);
});

test('U-04 dibuka: bisa dipilih di skenario, halaman publik Siap dipakai, kartu hasil kerja dan jebakan paket tersedia', function () {
    $this->seed(UnitSeeder::class);
    expect(ScenarioOptions::UNIT_CODES)->toContain('U-04')
        ->and(UnitCatalog::for('U-04')['status'])->toBe('Siap dipakai')
        ->and(collect(ScenarioOptions::rolesByUnit()['U-04'])->map->value->all())->toContain('quality_team', 'auditor', 'incident_reporter')
        ->and(WorkSummary::OUTPUTS)->toHaveKeys(['incident_reported', 'rca_finalized', 'fmea_finalized', 'quality_action_closed'])
        ->and(collect($this->ws->session->scenario->dataset->traps)->pluck('key')->all())->toContain('upper_bound_target', 'zero_denominator');

    $this->get(route('public.unit', 'u-04'))->assertOk()
        ->assertSee(['Siap dipakai', 'Pelaporan insiden keselamatan pasien, grading, dan RCA'])->assertDontSee('ditunda');
});
