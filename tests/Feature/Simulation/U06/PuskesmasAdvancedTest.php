<?php

use App\Actions\Simulation\Puskesmas\AddActivityParticipants;
use App\Actions\Simulation\Puskesmas\BuildRpkFromRuk;
use App\Actions\Simulation\Puskesmas\CreateProgramEvaluation;
use App\Actions\Simulation\Puskesmas\DeactivateProgramTarget;
use App\Actions\Simulation\Puskesmas\DecideActivityPlan;
use App\Actions\Simulation\Puskesmas\DeleteActivityParticipant;
use App\Actions\Simulation\Puskesmas\DeleteProgramActivity;
use App\Actions\Simulation\Puskesmas\FinalizeProgramEvaluation;
use App\Actions\Simulation\Puskesmas\SaveActivityParticipant;
use App\Actions\Simulation\Puskesmas\SaveActivityPlan;
use App\Actions\Simulation\Puskesmas\SaveActivityPlanLine;
use App\Actions\Simulation\Puskesmas\SaveFollowUpAction;
use App\Actions\Simulation\Puskesmas\SaveProgramActivity;
use App\Actions\Simulation\Puskesmas\SaveProgramEvaluation;
use App\Actions\Simulation\Puskesmas\SubmitActivityPlan;
use App\Actions\Simulation\Puskesmas\UpdateFollowUpStatus;
use App\Actions\Simulation\Reports\FinalizeReport;
use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\DenominatorSource;
use App\Enums\FollowUpStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Grading\AnswerKey;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimReport;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimTargetEstimate;
use App\Models\User;
use App\Simulation\Puskesmas\ActivityCalendar;
use App\Simulation\Puskesmas\ActivityTrace;
use App\Simulation\Puskesmas\EvaluationSheet;
use App\Simulation\Puskesmas\ProfileSummary;
use App\Simulation\Puskesmas\ProgramReportChecks;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-06 Puskesmas, backend lanjutan (langkah 18-4): RUK/RPK + persetujuan Kepala Puskesmas, kegiatan &
 * peserta, kalender, pemeriksaan V-1–V-5, laporan bulanan (sim_reports program_coverage) draf → final,
 * profil ringkas, evaluasi + RTL, penelusuran, dan kunci jawaban. Rancangan: docs/erd/14-u06-puskesmas.md.
 * Tanggal muat: Senin 15 Feb 2027 → "bulan lalu" = Januari 2027; RPK bulan ini: 17, 18, 24, 25 Feb.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = puskesmasWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function pkm4Program(): SimProgram
{
    return SimProgram::query()->where('code', 'PRG-01')->firstOrFail();
}

function pkm4Indicator(): SimProgramIndicator
{
    return SimProgramIndicator::query()->where('code', 'IND-01')->firstOrFail();
}

function pkm4Region(string $code): SimRegion
{
    return SimRegion::query()->where('code', $code)->firstOrFail();
}

function pkm4Employee(string $number): SimEmployee
{
    return SimEmployee::query()->where('employee_number', $number)->firstOrFail();
}

/** Baris RPK-0001 bertanggal tertentu (Y-m-d). */
function pkm4RpkLine(string $date): SimActivityPlanLine
{
    return SimActivityPlanLine::query()->whereDate('planned_on', $date)->whereHas('plan', fn ($q) => $q->where('plan_number', 'RPK-0001'))->firstOrFail();
}

/** Laporan bulanan cakupan IND-01 untuk bulan tertentu (Pengelola Data). */
function pkm4SaveReport($ws, string $month, ?string $notes = null, ?int $regionId = null): SimReport
{
    return asSimRole($ws, SimRole::DataManager, fn () => app(SaveReport::class)->handle(
        ReportType::ProgramCoverage,
        new ReportFilters(CarbonImmutable::parse($month.'-10'), CarbonImmutable::parse($month.'-10'), indicatorId: pkm4Indicator()->id, regionId: $regionId),
        '',
        $notes,
    ));
}

function pkm4RemoveDuplicate($ws): void
{
    asSimRole($ws, SimRole::DataManager, function () {
        $duplicate = SimProgramTarget::query()->where('target_number', 'SAS-0101')->firstOrFail();
        $original = SimProgramTarget::query()->where('target_number', 'SAS-0057')->firstOrFail();
        app(DeactivateProgramTarget::class)->handle($duplicate, 'Terdata dua kali (data ganda)', $original);
    });
}

/** @return array<string, string> status kunci jawaban U-06 per judul */
function pkm4AnswerStatuses($ws): array
{
    return collect((new AnswerKey($ws->refresh()))->checks())->where('unit', 'U-06')->pluck('status', 'title')->all();
}

function pkm4RukLineData(array $override = []): array
{
    return [
        'activity_kind' => 'weighing', 'name' => 'Penimbangan balita Posyandu Melati 1', 'objective' => 'Memantau pertumbuhan balita.',
        'target_value' => 25, 'target_unit' => 'balita', 'sim_region_id' => pkm4Region('DS-A')->id,
        'sim_network_unit_id' => SimRegion::query()->where('code', 'DS-A')->firstOrFail()->networkUnits()->where('code', 'PSY-A1')->value('id'),
        'planned_months' => [1, 4, 7, 10], 'executor_employee_id' => pkm4Employee('PKM-005')->id, 'cost_estimate' => '400.000',
        ...$override,
    ];
}

test('RUK disusun PJ Program, dikembalikan lalu disetujui Kepala Puskesmas, kemudian RPK disusun dari RUK', function () {
    $ws = $this->ws;

    // RUK tahun berjalan sudah ada di paket: tidak boleh dobel.
    asSimRole($ws, SimRole::ProgramPic, fn () => expect(fn () => app(SaveActivityPlan::class)->handle(['sim_program_id' => pkm4Program()->id, 'year' => 2027]))
        ->toThrow(BusinessRuleException::class, 'sudah ada (RUK-0001)'));

    $ruk = asSimRole($ws, SimRole::ProgramPic, function () {
        $ruk = app(SaveActivityPlan::class)->handle(['sim_program_id' => pkm4Program()->id, 'year' => 2028, 'notes' => 'Usulan latihan']);
        expect(fn () => app(SubmitActivityPlan::class)->handle($ruk))->toThrow(BusinessRuleException::class, 'Tambahkan baris kegiatan');
        expect(fn () => app(SaveActivityPlanLine::class)->handle($ruk, pkm4RukLineData(['planned_months' => []])))->toThrow(BusinessRuleException::class, 'minimal satu bulan');
        expect(fn () => app(SaveActivityPlanLine::class)->handle($ruk, pkm4RukLineData(['activity_kind' => 'imunisasi'])))->toThrow(BusinessRuleException::class, 'jenis kegiatan program');
        $line = app(SaveActivityPlanLine::class)->handle($ruk, pkm4RukLineData());
        expect($line->planned_months)->toBe([1, 4, 7, 10])->and((float) $line->cost_estimate)->toBe(400000.0);

        return app(SubmitActivityPlan::class)->handle($ruk);
    });
    expect($ruk->plan_number)->toBe('RUK-0002')->and($ruk->status)->toBe(ActivityPlanStatus::Submitted);

    // PJ Program tidak bisa menyetujui sendiri; pengembalian wajib beralasan.
    asSimRole($ws, SimRole::ProgramPic, fn () => expect(fn () => app(DecideActivityPlan::class)->handle($ruk, true))->toThrow(AuthorizationException::class));
    asSimRole($ws, SimRole::PuskesmasHead, function () use ($ruk) {
        expect(fn () => app(DecideActivityPlan::class)->handle($ruk, false, ''))->toThrow(BusinessRuleException::class, 'alasan pengembalian');
        app(DecideActivityPlan::class)->handle($ruk, false, 'Tambahkan biaya transport kader.');
    });
    expect($ruk->refresh()->status)->toBe(ActivityPlanStatus::Returned);

    asSimRole($ws, SimRole::ProgramPic, function () use ($ruk) {
        $line = $ruk->lines()->firstOrFail();
        app(SaveActivityPlanLine::class)->handle($ruk, pkm4RukLineData(['cost_estimate' => 480000]), $line);
        app(SubmitActivityPlan::class)->handle($ruk);
    });
    asSimRole($ws, SimRole::PuskesmasHead, fn () => app(DecideActivityPlan::class)->handle($ruk->refresh(), true, 'Disetujui.'));
    expect($ruk->refresh()->status)->toBe(ActivityPlanStatus::Approved);

    // Rencana yang disetujui tidak diubah lagi.
    asSimRole($ws, SimRole::ProgramPic, fn () => expect(fn () => app(SaveActivityPlanLine::class)->handle($ruk, pkm4RukLineData(), $ruk->lines()->firstOrFail()))
        ->toThrow(BusinessRuleException::class, 'tidak bisa diubah'));

    // RPK dari RUK disetujui: satu baris per bulan, tanggal kosong, biaya dibagi rata.
    $rpk = asSimRole($ws, SimRole::ProgramPic, function () use ($ruk) {
        $rpk = app(BuildRpkFromRuk::class)->handle($ruk->refresh());
        expect(fn () => app(BuildRpkFromRuk::class)->handle($ruk))->toThrow(BusinessRuleException::class, 'sudah ada (RPK-0002)');
        expect(fn () => app(SubmitActivityPlan::class)->handle($rpk))->toThrow(BusinessRuleException::class, '4 baris RPK tanpa tanggal');

        foreach ($rpk->lines()->get() as $line) {
            $month = $line->planned_months[0];
            expect(fn () => app(SaveActivityPlanLine::class)->handle($rpk, [...pkm4RukLineData(), 'ruk_line_id' => $line->ruk_line_id, 'planned_on' => '2027-0'.min($month, 9).'-05'], $line))
                ->toThrow(BusinessRuleException::class, 'di tahun 2028');
            app(SaveActivityPlanLine::class)->handle($rpk, [...pkm4RukLineData(['cost_estimate' => $line->cost_estimate]), 'ruk_line_id' => $line->ruk_line_id, 'planned_on' => sprintf('2028-%02d-05', $month)], $line);
        }

        // Baris tambahan di luar RUK wajib berketerangan.
        expect(fn () => app(SaveActivityPlanLine::class)->handle($rpk, [...pkm4RukLineData(), 'planned_on' => '2028-02-05']))->toThrow(BusinessRuleException::class, 'di luar RUK wajib diberi keterangan');
        app(SaveActivityPlanLine::class)->handle($rpk, [...pkm4RukLineData(), 'planned_on' => '2028-02-05', 'notes' => 'Penimbangan tambahan menjelang bulan vitamin A.']);

        return app(SubmitActivityPlan::class)->handle($rpk->refresh());
    });

    expect($rpk->plan_number)->toBe('RPK-0002')
        ->and($rpk->type)->toBe(ActivityPlanType::Rpk)
        ->and($rpk->source_plan_id)->toBe($ruk->id)
        ->and($rpk->lines()->count())->toBe(5)
        ->and($rpk->lines()->whereNotNull('ruk_line_id')->count())->toBe(4)
        ->and((float) $rpk->lines()->whereNotNull('ruk_line_id')->value('cost_estimate'))->toBe(120000.0);

    asSimRole($ws, SimRole::PuskesmasHead, fn () => app(DecideActivityPlan::class)->handle($rpk, true));
    expect($rpk->refresh()->status)->toBe(ActivityPlanStatus::Approved)
        ->and(Activity::query()->where('event', 'activity_plan_approved')->count())->toBe(2)
        ->and(Activity::query()->where('event', 'activity_plan_returned')->count())->toBe(1);

    // Pengelola Data tidak menyusun rencana.
    asSimRole($ws, SimRole::DataManager, fn () => expect(fn () => app(SaveActivityPlan::class)->handle(['sim_program_id' => pkm4Program()->id, 'year' => 2026]))->toThrow(AuthorizationException::class));
});

test('kegiatan dicatat pada baris RPK, peserta dari register sasaran, kalender menandai terlaksana dan terlewat', function () {
    $ws = $this->ws;
    $this->travelTo(now()->setDate(2027, 2, 17)->setTime(10, 0));
    $line = inWorkspace($ws, fn () => pkm4RpkLine('2027-02-17'));
    $data = fn (array $override = []) => [
        'sim_program_id' => pkm4Program()->id, 'activity_kind' => 'weighing', 'setting' => 'outside', 'held_on' => '2027-02-17',
        'sim_activity_plan_line_id' => $line->id, 'sim_region_id' => pkm4Region('DS-A')->id, 'sim_network_unit_id' => $line->sim_network_unit_id,
        'executor_employee_id' => pkm4Employee('PKM-005')->id, 'result_summary' => 'Balita ditimbang (catatan latihan).', 'follow_up' => 'Kader mengunjungi balita yang tidak hadir.',
        ...$override,
    ];

    $activity = asSimRole($ws, SimRole::PuskesmasOfficer, function () use ($data) {
        expect(fn () => app(SaveProgramActivity::class)->handle($data(['held_on' => '2027-02-18'])))->toThrow(BusinessRuleException::class, 'masa depan');
        expect(fn () => app(SaveProgramActivity::class)->handle($data(['activity_kind' => 'nutrition_counseling'])))->toThrow(BusinessRuleException::class, 'sama dengan jenis kegiatan pada baris RPK');
        expect(fn () => app(SaveProgramActivity::class)->handle($data(['sim_activity_plan_line_id' => null, 'sim_region_id' => null])))->toThrow(BusinessRuleException::class, 'Pilih desa');
        expect(fn () => app(SaveProgramActivity::class)->handle($data(['setting' => 'inside'])))->toThrow(BusinessRuleException::class, 'pilih poli');

        return app(SaveProgramActivity::class)->handle($data());
    });

    expect($activity->activity_number)->toBe('KGT-0007')
        ->and($activity->sim_activity_plan_line_id)->toBe($line->id)
        ->and($activity->recorder_sim_role)->toBe('puskesmas_officer');

    asSimRole($ws, SimRole::ProgramPic, fn () => expect(fn () => app(SaveProgramActivity::class)->handle($data()))->toThrow(BusinessRuleException::class, 'sudah dilaksanakan oleh KGT-0007'));

    // Peserta: centang banyak sasaran sekaligus, lalu lengkapi satu dengan rujukan; nama saja bila belum terdaftar.
    asSimRole($ws, SimRole::PuskesmasOfficer, function () use ($activity) {
        $targets = SimProgramTarget::query()->whereIn('target_number', ['SAS-0001', 'SAS-0002', 'SAS-0003'])->pluck('id')->all();
        expect(app(AddActivityParticipants::class)->handle($activity, $targets))->toBe(3);
        expect(fn () => app(AddActivityParticipants::class)->handle($activity, [$targets[0]]))->toThrow(BusinessRuleException::class, 'sudah tercatat');

        $participant = $activity->participants()->whereHas('target', fn ($q) => $q->where('target_number', 'SAS-0002'))->firstOrFail();
        expect(fn () => app(SaveActivityParticipant::class)->handle($activity, ['sim_program_target_id' => $participant->sim_program_target_id, 'referred' => true], $participant))
            ->toThrow(BusinessRuleException::class, 'tujuan rujukan');
        app(SaveActivityParticipant::class)->handle($activity, ['sim_program_target_id' => $participant->sim_program_target_id, 'served' => true, 'referred' => true, 'referral_destination' => 'Poli KIA-KB', 'result_note' => 'Catatan latihan.'], $participant);

        $guest = app(SaveActivityParticipant::class)->handle($activity, ['participant_name' => 'Balita tamu (fiktif)', 'served' => true]);
        expect($guest->sim_program_target_id)->toBeNull();
        app(DeleteActivityParticipant::class)->handle($guest);

        expect(fn () => app(SaveActivityParticipant::class)->handle($activity, []))->toThrow(BusinessRuleException::class, 'tulis nama peserta');
        expect(fn () => app(DeleteProgramActivity::class)->handle($activity))->toThrow(BusinessRuleException::class, 'sudah punya peserta');
    });

    expect($activity->participants()->count())->toBe(3)
        ->and($activity->participants()->where('referred', true)->value('referral_destination'))->toBe('Poli KIA-KB');

    // Kalender Februari: 17 Feb terlaksana, sisanya belum; tiga hari kemudian 18 Feb terlewat (V-5).
    $statuses = inWorkspace($ws, fn () => collect(ActivityCalendar::month(CarbonImmutable::parse('2027-02-01')))->map(fn ($e) => $e['line']->planned_on->format('d').':'.$e['status'])->all());
    expect($statuses)->toBe(['17:done', '18:upcoming', '24:upcoming', '25:upcoming']);

    $this->travelTo(now()->setDate(2027, 2, 20)->setTime(10, 0));
    $v5 = inWorkspace($ws, fn () => collect(ProgramReportChecks::run(pkm4Indicator(), CarbonImmutable::parse('2027-02-01')))->keyBy('code')['V-5']);
    expect($v5->passed())->toBeFalse()->and($v5->details[0])->toContain('Posyandu Melati 2')->and($v5->blocking)->toBeFalse();

    // Penelusuran: RUK → RPK → kegiatan; laporan & evaluasi belum ada.
    $trace = inWorkspace($ws, fn () => collect(ActivityTrace::for($activity->refresh()))->keyBy('key'));
    expect($trace['ruk']['number'])->toBe('RUK-0001')->and($trace['ruk']['found'])->toBeTrue()
        ->and($trace['rpk']['number'])->toBe('RPK-0001')->and($trace['rpk']['detail'])->toContain('17 Feb 2027')
        ->and($trace['activity']['number'])->toBe('KGT-0007')
        ->and($trace['report']['found'])->toBeFalse()
        ->and($trace['evaluation']['found'])->toBeFalse();

    // Laporan Februari: V-5 peringatan → wajib catatan; setelah final, penelusuran menemukan laporannya.
    $report = pkm4SaveReport($ws, '2027-02');
    asSimRole($ws, SimRole::DataManager, fn () => expect(fn () => app(FinalizeReport::class)->handle($report))->toThrow(BusinessRuleException::class, 'V-3, V-5'));
    $report = pkm4SaveReport($ws, '2027-02', 'Posyandu Melati 2 diundur karena hujan (catatan latihan).');
    asSimRole($ws, SimRole::DataManager, fn () => app(FinalizeReport::class)->handle($report));

    $trace = inWorkspace($ws, fn () => collect(ActivityTrace::for($activity->refresh()))->keyBy('key'));
    expect($trace['report']['found'])->toBeTrue()->and($trace['report']['number'])->toBe('Laporan bulanan IND-01 Februari 2027');
});

test('laporan bulanan Januari: sasaran ganda ditandai V-3, setelah dirapikan cakupan 90 / 66 / 78 dan bisa difinalkan', function () {
    $ws = $this->ws;
    $report = pkm4SaveReport($ws, '2027-01');

    expect($report->period_start->toDateString())->toBe('2027-01-01')
        ->and($report->period_end->toDateString())->toBe('2027-01-31')
        ->and($report->title)->toBe('Laporan bulanan IND-01 Januari 2027')
        ->and($report->filters['indicator'])->toBe(pkm4Indicator()->id)
        ->and($report->status)->toBe(ReportStatus::Draft);

    // Sebelum dirapikan: Desa B 33/51 = 64,7%; V-3 menandai SAS-0057 & SAS-0101.
    $table = inWorkspace($ws, fn () => $report->table());
    expect($table->rows[1])->toMatchArray(['region' => 'Desa B', 'numerator' => 33, 'denominator' => 51, 'coverage' => 64.7, 'status' => 'Belum tercapai'])
        ->and($table->total)->toMatchArray(['numerator' => 78, 'denominator' => 101]);

    $checks = inWorkspace($ws, fn () => collect(ProgramReportChecks::run(pkm4Indicator(), CarbonImmutable::parse('2027-01-01')))->keyBy('code'));
    expect($checks['V-1']->passed())->toBeTrue()->and($checks['V-2']->passed())->toBeTrue()
        ->and($checks['V-3']->passed())->toBeFalse()->and($checks['V-3']->details[0])->toContain('SAS-0057 & SAS-0101')
        ->and($checks['V-4']->passed())->toBeTrue()->and($checks['V-5']->passed())->toBeTrue();

    asSimRole($ws, SimRole::DataManager, fn () => expect(fn () => app(FinalizeReport::class)->handle($report))->toThrow(BusinessRuleException::class, 'Ada peringatan V-3'));
    asSimRole($ws, SimRole::PuskesmasHead, fn () => expect(fn () => app(FinalizeReport::class)->handle($report))->toThrow(AuthorizationException::class));

    pkm4RemoveDuplicate($ws);
    asSimRole($ws, SimRole::DataManager, fn () => app(FinalizeReport::class)->handle($report->refresh()));
    $report->refresh();

    $table = inWorkspace($ws, fn () => $report->table());
    expect($report->status)->toBe(ReportStatus::Final)
        ->and($table->rows[0])->toMatchArray(['region' => 'Desa A', 'numerator' => 45, 'denominator' => 50, 'coverage' => 90.0, 'target' => 85.0, 'gap' => 5.0, 'status' => 'Tercapai', 'visits' => 46])
        ->and($table->rows[1])->toMatchArray(['region' => 'Desa B', 'numerator' => 33, 'denominator' => 50, 'coverage' => 66.0, 'gap' => -19.0, 'status' => 'Belum tercapai'])
        ->and($table->total)->toMatchArray(['numerator' => 78, 'denominator' => 100, 'coverage' => 78.0, 'gap' => -7.0])
        ->and(collect($table->summary)->pluck('value', 'label')->all())->toMatchArray(['Orang dilayani' => 78, 'Kunjungan dilayani' => 79, 'Kegiatan terencana (RPK)' => 5, 'Kegiatan terencana yang terlaksana' => 5])
        ->and(collect($report->result_snapshot['checks'])->pluck('code')->all())->toBe(['V-1', 'V-2', 'V-3', 'V-4', 'V-5'])
        ->and($report->filterLabels()['program'])->toContain('IND-01');

    // Angka final dibekukan: data berubah sesudahnya, laporan tetap.
    asSimRole($ws, SimRole::DataManager, fn () => app(DeactivateProgramTarget::class)->handle(SimProgramTarget::query()->where('target_number', 'SAS-0001')->firstOrFail(), 'Pindah domisili ke luar wilayah'));
    expect(inWorkspace($ws, fn () => $report->refresh()->table())->total['denominator'])->toBe(100);

    // Saringan desa: hanya Desa B; U-03 membangun tabel yang sama dari saringan yang sama.
    $desaB = pkm4SaveReport($ws, '2027-01', null, inWorkspace($ws, fn () => pkm4Region('DS-B')->id));
    $rebuilt = inWorkspace($ws, fn () => app(ReportBuilder::class)->build(ReportType::ProgramCoverage, ReportFilters::programMonth(CarbonImmutable::parse('2027-01-01'), pkm4Indicator()->id, pkm4Region('DS-B')->id)));
    expect($desaB->title)->toBe('Laporan bulanan IND-01 Desa B Januari 2027')
        ->and(inWorkspace($ws, fn () => $desaB->table())->rows)->toBe($rebuilt->rows)
        ->and($rebuilt->rows)->toHaveCount(1);
});

test('pemeriksaan V-1 memblokir finalisasi dan jenis laporan menyesuaikan fasilitas', function () {
    $ws = $this->ws;
    $indicator = inWorkspace($ws, function () {
        SimTargetEstimate::query()->where('target_group', 'balita')->where('year', 2027)->where('sim_region_id', pkm4Region('DS-B')->id)->delete();

        return SimProgramIndicator::query()->create([
            'sim_program_id' => pkm4Program()->id, 'code' => 'IND-02', 'name' => 'Cakupan balita ditimbang (sasaran profil)', 'definition' => 'Latihan.',
            'numerator_definition' => 'Balita ditimbang', 'denominator_definition' => 'Angka sasaran balita profil wilayah',
            'denominator_source' => DenominatorSource::Estimate, 'target_group' => 'balita', 'counted_kinds' => ['weighing'],
            'target_percent' => 85, 'frequency' => 'monthly', 'is_active' => true,
        ]);
    });

    $report = asSimRole($ws, SimRole::DataManager, fn () => app(SaveReport::class)->handle(ReportType::ProgramCoverage, ReportFilters::programMonth(CarbonImmutable::parse('2027-01-01'), $indicator->id), '', 'Catatan.'));
    asSimRole($ws, SimRole::DataManager, function () use ($report) {
        expect(fn () => app(FinalizeReport::class)->handle($report))->toThrow(BusinessRuleException::class, 'V-1 Desa B: penyebut kosong');
        expect(fn () => app(SaveReport::class)->handle(ReportType::ProgramCoverage, ReportFilters::programMonth(CarbonImmutable::parse('2027-03-01'), pkm4Indicator()->id), ''))
            ->toThrow(BusinessRuleException::class, 'bulan yang sudah berjalan');
        expect(fn () => app(SaveReport::class)->handle(ReportType::BedIndicators, ReportFilters::lastDays(30), ''))->toThrow(BusinessRuleException::class, 'hanya untuk rumah sakit');
    });

    expect(ReportType::forFacility(true))->toContain(ReportType::ProgramCoverage)->not->toContain(ReportType::BedIndicators)
        ->and(ReportType::forFacility(false))->toContain(ReportType::BedIndicators)->not->toContain(ReportType::ProgramCoverage);

    // Di ruang rumah sakit laporan cakupan program ditolak.
    $rs = seededWorkspace('RS');
    asSimRole($rs, SimRole::Analyst, fn () => expect(fn () => app(SaveReport::class)->handle(ReportType::ProgramCoverage, ReportFilters::programMonth(CarbonImmutable::parse('2027-01-01'), 1), ''))
        ->toThrow(BusinessRuleException::class, 'hanya tersedia di ruang simulasi Puskesmas'));
});

test('lembar evaluasi: desa di bawah target wajib kendala dan RTL, angka dibekukan, status RTL tetap bisa diperbarui', function () {
    $ws = $this->ws;
    pkm4RemoveDuplicate($ws);

    $evaluation = asSimRole($ws, SimRole::ProgramPic, function () {
        expect(fn () => app(CreateProgramEvaluation::class)->handle(pkm4Indicator(), '2027-03'))->toThrow(BusinessRuleException::class, 'sudah berjalan');
        $evaluation = app(CreateProgramEvaluation::class)->handle(pkm4Indicator(), '2027-01');
        expect(fn () => app(CreateProgramEvaluation::class)->handle(pkm4Indicator(), '2027-01'))->toThrow(BusinessRuleException::class, 'sudah ada (EVL-0001)');

        return $evaluation;
    });

    expect($evaluation->evaluation_number)->toBe('EVL-0001')->and($evaluation->lines()->count())->toBe(2);

    $sheet = inWorkspace($ws, fn () => EvaluationSheet::for($evaluation));
    expect($sheet['rows'][0]['coverage']->coverage())->toBe(90.0)->and($sheet['rows'][0]['coverage']->reached())->toBeTrue()
        ->and($sheet['rows'][1]['coverage']->coverage())->toBe(66.0)->and($sheet['rows'][1]['coverage']->reached())->toBeFalse()
        ->and($sheet['total']->coverage())->toBe(78.0);

    $desaB = inWorkspace($ws, fn () => pkm4Region('DS-B'));
    asSimRole($ws, SimRole::ProgramPic, function () use ($evaluation, $desaB) {
        expect(fn () => app(FinalizeProgramEvaluation::class)->handle($evaluation))->toThrow(BusinessRuleException::class, 'lokakarya mini');
        app(SaveProgramEvaluation::class)->handle($evaluation, ['meeting_on' => '2027-02-10', 'meeting_notes' => 'Lokakarya mini membahas cakupan Desa B (catatan latihan).']);
        expect(fn () => app(FinalizeProgramEvaluation::class)->handle($evaluation->refresh()))->toThrow(BusinessRuleException::class, 'Desa B: belum mencapai target, tulis kendalanya; Desa B: belum mencapai target, susun minimal satu RTL');

        app(SaveProgramEvaluation::class)->handle($evaluation, ['meeting_on' => '2027-02-10', 'meeting_notes' => 'Lokakarya mini membahas cakupan Desa B (catatan latihan).', 'constraints' => [$desaB->id => 'Jadwal Posyandu bentrok dengan musim panen.']]);
        expect(fn () => app(SaveFollowUpAction::class)->handle($evaluation, ['sim_region_id' => $desaB->id, 'problem' => 'Kehadiran rendah', 'action' => 'Jadwal sore', 'due_on' => '2027-03-31']))
            ->toThrow(BusinessRuleException::class, 'penanggung jawab');
        app(SaveFollowUpAction::class)->handle($evaluation, [
            'sim_region_id' => $desaB->id, 'problem' => 'Kehadiran balita Desa B rendah (66,0%).', 'action' => 'Pindahkan jadwal Posyandu Anggrek ke sore hari dan kunjungan rumah oleh kader.',
            'pic_employee_id' => pkm4Employee('PKM-006')->id, 'due_on' => '2027-03-31',
        ]);
        app(FinalizeProgramEvaluation::class)->handle($evaluation->refresh());
    });

    $evaluation->refresh();
    $lineB = $evaluation->lines()->where('sim_region_id', $desaB->id)->firstOrFail();
    $action = $evaluation->followUps()->firstOrFail();
    expect($evaluation->isFinal())->toBeTrue()
        ->and($lineB->numerator)->toBe(33)->and($lineB->denominator)->toBe(50)->and((float) $lineB->coverage)->toBe(66.0)
        ->and($action->action_number)->toBe('RTL-0001')->and($action->status)->toBe(FollowUpStatus::Planned);

    // Data berubah setelah final: lembar tetap memakai angka yang dibekukan.
    asSimRole($ws, SimRole::DataManager, fn () => app(DeactivateProgramTarget::class)->handle(SimProgramTarget::query()->where('target_number', 'SAS-0060')->firstOrFail(), 'Pindah domisili ke luar wilayah'));
    expect(inWorkspace($ws, fn () => EvaluationSheet::for($evaluation->refresh()))['rows'][1]['coverage']->denominator)->toBe(50);

    asSimRole($ws, SimRole::ProgramPic, function () use ($evaluation, $action, $desaB) {
        expect(fn () => app(SaveFollowUpAction::class)->handle($evaluation, ['sim_region_id' => $desaB->id, 'problem' => 'x', 'action' => 'y', 'pic_employee_id' => pkm4Employee('PKM-006')->id, 'due_on' => '2027-03-31']))
            ->toThrow(BusinessRuleException::class, 'sudah final');
        app(UpdateFollowUpStatus::class)->handle($action, FollowUpStatus::InProgress, 'Jadwal sore mulai dicoba.');
        expect(fn () => app(UpdateFollowUpStatus::class)->handle($action->refresh(), FollowUpStatus::Done, ''))->toThrow(BusinessRuleException::class, 'catatan hasil');
        app(UpdateFollowUpStatus::class)->handle($action->refresh(), FollowUpStatus::Done, 'Kehadiran Februari naik (catatan latihan).');
    });

    expect($action->refresh()->status)->toBe(FollowUpStatus::Done)
        ->and($action->done_on->toDateString())->toBe('2027-02-15')
        ->and(Activity::query()->where('event', 'follow_up_status_updated')->count())->toBe(2);

    asSimRole($ws, SimRole::PuskesmasOfficer, fn () => expect(fn () => app(CreateProgramEvaluation::class)->handle(pkm4Indicator(), '2026-12'))->toThrow(AuthorizationException::class));
});

test('profil ringkas merangkum wilayah, layanan, dan capaian program', function () {
    $summary = inWorkspace($this->ws, fn () => ProfileSummary::for(CarbonImmutable::parse('2027-01-01')));

    expect($summary['population'])->toBe(6230)
        ->and($summary['households'])->toBe(1755)
        ->and($summary['networks'])->toMatchArray(['Posyandu' => 4])
        ->and($summary['visits'])->toBeGreaterThan(0)
        ->and($summary['referrals'])->toBe(1)
        ->and($summary['programs'])->toHaveCount(1)
        ->and($summary['programs'][0]->total->numerator)->toBe(78);
});

test('kunci jawaban U-06 berubah sesuai pekerjaan kelompok', function () {
    $ws = $this->ws;
    $statuses = pkm4AnswerStatuses($ws);
    expect($statuses)->toMatchArray([
        'Laporan bulanan cakupan Januari 2027 (final)' => 'pending',
        'Lembar evaluasi final dengan RTL untuk Desa B' => 'pending',
        'Jebakan: sasaran terdata dua kali' => 'pending',
        'Jebakan: satu balita dilayani dua kali' => 'info',
        'Kegiatan bulan ini tercatat pada baris RPK' => 'pending',
    ]);

    pkm4RemoveDuplicate($ws);
    $report = pkm4SaveReport($ws, '2027-01');
    asSimRole($ws, SimRole::DataManager, fn () => app(FinalizeReport::class)->handle($report));

    $desaB = inWorkspace($ws, fn () => pkm4Region('DS-B'));
    asSimRole($ws, SimRole::ProgramPic, function () use ($desaB) {
        $evaluation = app(CreateProgramEvaluation::class)->handle(pkm4Indicator(), '2027-01');
        app(SaveProgramEvaluation::class)->handle($evaluation, ['meeting_on' => '2027-02-10', 'meeting_notes' => 'Hasil lokakarya mini (latihan).', 'constraints' => [$desaB->id => 'Musim panen.']]);
        app(SaveFollowUpAction::class)->handle($evaluation, ['sim_region_id' => $desaB->id, 'problem' => 'Cakupan Desa B 66,0%.', 'action' => 'Jadwal Posyandu sore.', 'pic_employee_id' => pkm4Employee('PKM-006')->id, 'due_on' => '2027-03-31']);
        app(FinalizeProgramEvaluation::class)->handle($evaluation->refresh());
    });

    $this->travelTo(now()->setDate(2027, 2, 17)->setTime(10, 0));
    asSimRole($ws, SimRole::PuskesmasOfficer, function () {
        $line = pkm4RpkLine('2027-02-17');
        app(SaveProgramActivity::class)->handle(['sim_program_id' => pkm4Program()->id, 'activity_kind' => 'weighing', 'setting' => 'outside', 'held_on' => '2027-02-17', 'sim_activity_plan_line_id' => $line->id, 'sim_region_id' => $line->sim_region_id]);
    });

    expect(pkm4AnswerStatuses($ws))->toMatchArray([
        'Laporan bulanan cakupan Januari 2027 (final)' => 'match',
        'Lembar evaluasi final dengan RTL untuk Desa B' => 'match',
        'Jebakan: sasaran terdata dua kali' => 'match',
        'Kegiatan bulan ini tercatat pada baris RPK' => 'match',
    ]);
});

test('tindakan lanjutan U-06 ditolak di ruang rumah sakit', function () {
    $rs = seededWorkspace('RS');
    asSimRole($rs, SimRole::ProgramPic, fn () => expect(fn () => app(SaveActivityPlan::class)->handle(['sim_program_id' => 1, 'year' => 2027]))
        ->toThrow(BusinessRuleException::class, 'hanya tersedia di ruang simulasi Puskesmas'));
    expect(SimActivityPlan::query()->withoutGlobalScopes()->where('sim_workspace_id', $rs->id)->count())->toBe(0)
        ->and(SimProgramEvaluation::query()->withoutGlobalScopes()->where('sim_workspace_id', $rs->id)->count())->toBe(0)
        ->and(SimServiceUnit::query()->withoutGlobalScopes()->where('sim_workspace_id', $rs->id)->exists())->toBeTrue()
        ->and(SimProgramActivity::query()->withoutGlobalScopes()->where('sim_workspace_id', $rs->id)->count())->toBe(0);
});
