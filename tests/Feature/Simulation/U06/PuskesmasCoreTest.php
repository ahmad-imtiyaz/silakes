<?php

use App\Actions\Simulation\Puskesmas\DeactivateProgramTarget;
use App\Actions\Simulation\Puskesmas\ReactivateProgramTarget;
use App\Actions\Simulation\Puskesmas\SaveFacilityProfile;
use App\Actions\Simulation\Puskesmas\SaveNetworkUnit;
use App\Actions\Simulation\Puskesmas\SaveProgram;
use App\Actions\Simulation\Puskesmas\SaveProgramIndicator;
use App\Actions\Simulation\Puskesmas\SaveProgramTarget;
use App\Actions\Simulation\Puskesmas\SaveRegion;
use App\Actions\Simulation\Puskesmas\SaveTargetEstimate;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\FacilityType;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimReferral;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimTargetEstimate;
use App\Models\Simulation\SimVisit;
use App\Models\User;
use App\Simulation\Datasets\PuskesmasSukamajuDataset;
use App\Simulation\Examiners;
use App\Simulation\Puskesmas\CoverageCalculator;
use App\Simulation\Puskesmas\TargetDuplicates;
use App\Simulation\SimGate;
use App\Support\SimNavigation;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-06 Puskesmas, backend inti (langkah 18-2): ruang Puskesmas, wilayah & jejaring, tabel sasaran,
 * register sasaran ber-pengenal, program & kamus indikator, penghitung cakupan, paket Puskesmas Sukamaju.
 * Rancangan: docs/erd/14-u06-puskesmas.md. Tanggal uji: Senin 15 Feb 2027 → "bulan lalu" = Januari 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = puskesmasWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function pkmTarget(string $number): SimProgramTarget
{
    return SimProgramTarget::query()->where('target_number', $number)->firstOrFail();
}

function pkmRegion(string $code): SimRegion
{
    return SimRegion::query()->where('code', $code)->firstOrFail();
}

function pkmIndicator(): SimProgramIndicator
{
    return SimProgramIndicator::query()->where('code', 'IND-01')->firstOrFail();
}

function pkmEmployee(string $number): SimEmployee
{
    return SimEmployee::query()->where('employee_number', $number)->firstOrFail();
}

/**
 * Ringkas hasil cakupan: [kode desa => [pembilang, penyebut, cakupan]] + 'total'.
 *
 * @param  list<int>|null  $regions
 * @return array<string, array{0: int, 1: ?int, 2: ?float}>
 */
function pkmCoverage(string $month = '2027-01-01', ?array $regions = null): array
{
    $result = app(CoverageCalculator::class)->calculate(pkmIndicator()->refresh(), CarbonImmutable::parse($month), $regions);
    $rows = [];
    foreach ($result->rows as $row) {
        $rows[$row->region->code] = [$row->numerator, $row->denominator, $row->coverage()];
    }
    $rows['total'] = [$result->total->numerator, $result->total->denominator, $result->total->coverage()];

    return $rows;
}

test('paket Puskesmas Sukamaju mengisi ruang Puskesmas tanpa data khusus rumah sakit', function () {
    inWorkspace($this->ws, function () {
        $facility = SimFacility::query()->sole();
        expect($facility->type)->toBe(FacilityType::Puskesmas)
            ->and($facility->code)->toBe('PKM-SKM')
            ->and($facility->logoSlot())->toBe('logo-puskesmas-simulasi')
            ->and($facility->profile['category'])->toBe('Puskesmas non-rawat inap')
            ->and(SimRegion::query()->orderBy('code')->pluck('name')->all())->toBe(['Desa A', 'Desa B'])
            ->and(SimNetworkUnit::query()->count())->toBe(6)
            ->and(SimTargetEstimate::query()->where('year', 2027)->count())->toBe(8)
            ->and(SimProgramTarget::query()->count())->toBe(101)
            ->and(SimProgramTarget::query()->max('target_number'))->toBe('SAS-0101')
            ->and(pkmTarget('SAS-0003')->patient->rm_number)->toBe('SIM-000011')
            ->and(pkmTarget('SAS-0003')->networkUnit->name)->toBe('Posyandu Melati 1');

        $program = SimProgram::query()->sole();
        expect($program->code)->toBe('PRG-01')
            ->and($program->pic->employee_number)->toBe('PKM-004')
            ->and($program->activityKindName('weighing'))->toBe('Penimbangan balita')
            ->and((float) pkmIndicator()->target_percent)->toBe(85.0);

        $ruk = SimActivityPlan::query()->where('type', ActivityPlanType::Ruk)->sole();
        $rpk = SimActivityPlan::query()->where('type', ActivityPlanType::Rpk)->sole();
        expect([$ruk->plan_number, $ruk->status, $ruk->year])->toBe(['RUK-0001', ActivityPlanStatus::Approved, 2027])
            ->and([$rpk->plan_number, $rpk->source_plan_id])->toBe(['RPK-0001', $ruk->id])
            ->and($rpk->lines()->count())->toBe(9)
            ->and($rpk->lines()->first()->planned_on->toDateString())->toBe('2027-01-05')
            ->and($rpk->lines()->first()->rukLine->name)->toBe('Penimbangan balita Posyandu Melati 1');

        $activities = SimProgramActivity::query()->orderBy('activity_number')->get();
        expect($activities->pluck('activity_number')->all())->toBe(['KGT-0001', 'KGT-0002', 'KGT-0003', 'KGT-0004', 'KGT-0005', 'KGT-0006'])
            ->and($activities->map(fn ($a) => $a->participants()->count())->all())->toBe([23, 22, 17, 16, 3, 1])
            ->and($activities->first()->held_on->toDateString())->toBe('2027-01-05')
            ->and($activities->last()->planLine)->toBeNull()
            ->and($activities->last()->participants()->first()->visit->patient->rm_number)->toBe('SIM-000011');

        // Register kunjungan & rujukan: 6 kunjungan riwayat, satu dirujuk keluar.
        expect(SimVisit::query()->count())->toBe(6)
            ->and(SimReferral::query()->sole()->destination)->toContain('RSU Sehat Bersama')
            ->and(SimVisit::query()->whereHas('patient', fn ($q) => $q->where('rm_number', 'SIM-000011'))->value('registered_at')->toDateString())->toBe('2027-01-20');

        // Data khusus rumah sakit tidak ikut.
        expect(SimItem::query()->count())->toBe(0)
            ->and(SimAccount::query()->count())->toBe(0)
            ->and(SimShift::query()->count())->toBe(0);
    });
});

test('cakupan bulan lalu sesuai bukti praktik setelah sasaran ganda dirapikan', function () {
    asSimRole($this->ws, SimRole::DataManager, function () {
        // Jebakan duplicate_target: penyebut Desa B tampak 51.
        expect(pkmCoverage())->toBe([
            'DS-A' => [45, 50, 90.0],
            'DS-B' => [33, 51, 64.7],
            'total' => [78, 101, 77.2],
        ]);

        app(DeactivateProgramTarget::class)->handle(pkmTarget('SAS-0101'), 'Didata dua kali di Posyandu Anggrek 2', pkmTarget('SAS-0057'));

        $result = app(CoverageCalculator::class)->calculate(pkmIndicator(), CarbonImmutable::parse('2027-01-01'));
        $expected = PuskesmasSukamajuDataset::expectedResults()['U-06']['coverage_case'];

        foreach ($expected['regions'] as $code => $row) {
            expect([$result->row($code)->numerator, $result->row($code)->denominator, $result->row($code)->coverage()])
                ->toBe([$row['numerator'], $row['denominator'], $row['coverage']]);
        }

        expect([$result->total->numerator, $result->total->denominator, $result->total->coverage()])->toBe([78, 100, 78.0])
            ->and($result->row('DS-A')->reached())->toBeTrue()
            ->and($result->row('DS-B')->reached())->toBeFalse()
            ->and($result->row('DS-B')->gap())->toBe(-19.0)
            ->and($result->total->reached())->toBeFalse()
            ->and(array_map(fn ($row) => $row->region->code, $result->belowTarget()))->toBe([$expected['follow_up_region']]);

        // Jebakan double_visit: Desa A 46 kunjungan, tetapi 45 orang.
        expect([$result->row('DS-A')->visits, $result->row('DS-A')->numerator])->toBe([46, 45])
            ->and($result->unidentifiedVisits)->toBe(0); // peserta penyuluhan (tanpa pengenal) tidak dihitung indikator
    });
});

test('cakupan dihitung ulang menurut sasaran, wilayah, periode, dan sumber penyebut', function () {
    asSimRole($this->ws, SimRole::ProgramPic, function () {
        // Wilayah: hanya Desa A.
        expect(pkmCoverage('2027-01-01', [pkmRegion('DS-A')->id]))->toBe(['DS-A' => [45, 50, 90.0], 'total' => [45, 50, 90.0]]);

        // Periode: bulan berjalan belum ada penimbangan.
        expect(pkmCoverage('2027-02-01'))->toBe(['DS-A' => [0, 50, 0.0], 'DS-B' => [0, 51, 0.0], 'total' => [0, 101, 0.0]]);

        // Sasaran: balita SAS-0010 (tidak hadir) dicatat dilayani → pembilang Desa A naik tanpa angka diketik ulang.
        SimActivityParticipant::query()->create([
            'sim_program_activity_id' => SimProgramActivity::query()->where('activity_number', 'KGT-0001')->value('id'),
            'sim_program_target_id' => pkmTarget('SAS-0010')->id,
            'served' => true,
        ]);
        expect(pkmCoverage()['DS-A'])->toBe([46, 50, 92.0]);

        // Sumber penyebut dipilih per indikator: angka tabel sasaran profil wilayah (50 dan 50).
        $indicator = pkmIndicator();
        app(SaveProgramIndicator::class)->handle($indicator->program, [
            ...$indicator->only(['code', 'name', 'definition', 'numerator_definition', 'denominator_definition', 'target_group', 'counted_kinds', 'verification_source']),
            'target_percent' => 85,
            'denominator_source' => 'estimate',
        ], $indicator);

        expect(pkmCoverage())->toBe(['DS-A' => [46, 50, 92.0], 'DS-B' => [33, 50, 66.0], 'total' => [79, 100, 79.0]]);

        // Tabel sasaran tahun 2026 tidak ada → penyebut kosong (V-1), gabungan tidak dihitung.
        $result = app(CoverageCalculator::class)->calculate(pkmIndicator(), CarbonImmutable::parse('2026-12-01'));
        expect($result->row('DS-A')->missingDenominator())->toBeTrue()
            ->and($result->row('DS-A')->coverage())->toBeNull()
            ->and(count($result->missingDenominators()))->toBe(2)
            ->and($result->total->coverage())->toBeNull();
    });
});

test('calon sasaran ganda ditandai dan pendataan orang yang sama ditolak', function () {
    asSimRole($this->ws, SimRole::PuskesmasOfficer, function () {
        $groups = app(TargetDuplicates::class)->groups('balita');
        expect($groups)->toHaveCount(1)
            ->and($groups->first()->pluck('target_number')->all())->toBe(['SAS-0057', 'SAS-0101'])
            ->and(app(TargetDuplicates::class)->extraCount('balita'))->toBe(1);

        $original = pkmTarget('SAS-0057');
        $input = [
            'target_group' => 'balita',
            'name' => '  '.mb_strtoupper($original->name).' ',
            'sex' => $original->sex->value,
            'birth_date' => $original->birth_date->toDateString(),
            'sim_region_id' => $original->sim_region_id,
            'sim_network_unit_id' => $original->sim_network_unit_id,
        ];

        expect(fn () => app(SaveProgramTarget::class)->handle($input))->toThrow(BusinessRuleException::class, 'SAS-0057');

        $new = app(SaveProgramTarget::class)->handle(['name' => 'Gilang Saputra', 'sex' => 'male', 'birth_date' => '2025-03-10'] + $input);
        expect($new->target_number)->toBe('SAS-0102')
            ->and($new->registered_on->toDateString())->toBe('2027-02-15')
            ->and($new->recorded_by)->toBe(auth()->id())
            ->and(Activity::query()->where('event', 'program_target_created')->exists())->toBeTrue();

        $forced = app(SaveProgramTarget::class)->handle($input + ['not_duplicate' => true]);
        expect($forced->target_number)->toBe('SAS-0103');

        // Posyandu harus di desa domisili; tanggal tidak boleh di masa depan; pasien hanya satu sasaran per kelompok.
        expect(fn () => app(SaveProgramTarget::class)->handle(['name' => 'Uji', 'sim_network_unit_id' => SimNetworkUnit::query()->where('code', 'PSY-A1')->value('id')] + $input))
            ->toThrow(BusinessRuleException::class, 'desa domisili')
            ->and(fn () => app(SaveProgramTarget::class)->handle(['name' => 'Uji', 'birth_date' => '2027-03-01'] + $input))
            ->toThrow(BusinessRuleException::class, 'masa depan')
            ->and(fn () => app(SaveProgramTarget::class)->handle(['name' => 'Uji', 'sim_patient_id' => pkmTarget('SAS-0003')->sim_patient_id] + $input))
            ->toThrow(BusinessRuleException::class, 'SAS-0003');
    });
});

test('sasaran ganda dinonaktifkan dengan alasan dan riwayatnya pindah ke sasaran asli', function () {
    $activityId = fn (string $number) => SimProgramActivity::query()->where('activity_number', $number)->value('id');

    asSimRole($this->ws, SimRole::DataManager, function () use ($activityId) {
        $duplicate = pkmTarget('SAS-0101');
        $original = pkmTarget('SAS-0057');
        // Duplikat sempat tercatat di penyuluhan (pindah) dan di kegiatan yang juga memuat sasaran asli (dibuang).
        SimActivityParticipant::query()->create(['sim_program_activity_id' => $activityId('KGT-0005'), 'sim_program_target_id' => $duplicate->id, 'served' => true]);
        SimActivityParticipant::query()->create(['sim_program_activity_id' => $activityId('KGT-0003'), 'sim_program_target_id' => $duplicate->id, 'served' => true]);

        expect(fn () => app(DeactivateProgramTarget::class)->handle($duplicate, 'dup'))->toThrow(BusinessRuleException::class, 'minimal 5 karakter')
            ->and(fn () => app(DeactivateProgramTarget::class)->handle($duplicate, 'Data ganda', $duplicate))->toThrow(BusinessRuleException::class, 'berbeda');

        app(DeactivateProgramTarget::class)->handle($duplicate, 'Didata dua kali oleh kader berbeda', $original);

        expect($duplicate->refresh()->is_active)->toBeFalse()
            ->and($duplicate->duplicateOf->target_number)->toBe('SAS-0057')
            ->and($duplicate->participations()->count())->toBe(0)
            ->and(SimActivityParticipant::query()->where('sim_program_activity_id', $activityId('KGT-0005'))->where('sim_program_target_id', $original->id)->exists())->toBeTrue()
            ->and(SimActivityParticipant::query()->where('sim_program_activity_id', $activityId('KGT-0003'))->where('sim_program_target_id', $original->id)->count())->toBe(1)
            ->and(app(TargetDuplicates::class)->groups())->toHaveCount(0);

        $log = Activity::query()->where('event', 'program_target_deactivated')->sole();
        expect($log->properties['reason'])->toBe('Didata dua kali oleh kader berbeda')
            ->and($log->properties['duplicate_of'])->toBe('SAS-0057')
            ->and($log->properties['sim_role'])->toBe('data_manager');

        expect(fn () => app(DeactivateProgramTarget::class)->handle($duplicate->refresh(), 'Dinonaktifkan lagi'))->toThrow(BusinessRuleException::class, 'sudah nonaktif')
            ->and(fn () => app(SaveProgramTarget::class)->handle(['name' => 'Ubah'], $duplicate))->toThrow(BusinessRuleException::class, 'nonaktif');

        app(ReactivateProgramTarget::class)->handle($duplicate, 'Ternyata keliru dinonaktifkan');
        expect($duplicate->refresh()->is_active)->toBeTrue()
            ->and($duplicate->duplicate_of_id)->toBeNull();
    });
});

test('Pengelola Data memperbarui profil, wilayah, jejaring, dan tabel sasaran', function () {
    asSimRole($this->ws, SimRole::DataManager, function () {
        expect(fn () => app(SaveFacilityProfile::class)->handle([
            'name' => 'Puskesmas Sukamaju', 'district' => 'Kecamatan Sukamaju (fiktif)',
            'head_employee_id' => pkmEmployee('PKM-001')->id, 'area_km2' => '18,5x',
        ]))->toThrow(BusinessRuleException::class, 'Luas wilayah');

        $facility = app(SaveFacilityProfile::class)->handle([
            'name' => 'Puskesmas Sukamaju', 'district' => 'Kecamatan Sukamaju (fiktif)', 'category' => 'Puskesmas non-rawat inap',
            'head_employee_id' => pkmEmployee('PKM-001')->id, 'area_km2' => '19.25', 'data_source' => 'Profil 2027 (fiktif)', 'data_year' => 2027,
        ]);
        expect($facility->profile['head_employee'])->toBe('PKM-001')
            ->and($facility->profile['area_km2'])->toBe(19.25)
            ->and($facility->code)->toBe('PKM-SKM');

        $region = app(SaveRegion::class)->handle(['code' => 'ds-c', 'name' => 'Kelurahan C', 'type' => 'urban_village', 'population' => '2100', 'households' => 600, 'data_source' => 'Data kelurahan (fiktif)', 'data_year' => 2027]);
        expect($region->code)->toBe('DS-C')
            ->and(fn () => app(SaveRegion::class)->handle(['code' => 'DS-A', 'name' => 'Desa Lain', 'type' => 'village']))->toThrow(BusinessRuleException::class, 'sudah dipakai')
            ->and(fn () => app(SaveRegion::class)->handle(['code' => 'DS-D', 'name' => 'Desa D', 'type' => 'village', 'population' => -5]))->toThrow(BusinessRuleException::class, 'Jumlah penduduk');

        $posyandu = app(SaveNetworkUnit::class)->handle(['sim_region_id' => $region->id, 'type' => 'posyandu', 'code' => 'PSY-C1', 'name' => 'Posyandu Kenanga 1', 'cadre_count' => 5]);
        $pustu = app(SaveNetworkUnit::class)->handle(['sim_region_id' => $region->id, 'type' => 'pustu', 'code' => 'PST-C', 'name' => 'Pustu C', 'cadre_count' => 5]);
        expect($posyandu->cadre_count)->toBe(5)
            ->and($pustu->cadre_count)->toBeNull();

        // Tabel sasaran: simpan ulang desa × kelompok × tahun = memperbarui, bukan menambah baris.
        app(SaveTargetEstimate::class)->handle(['sim_region_id' => pkmRegion('DS-A')->id, 'target_group' => 'balita', 'year' => 2027, 'estimated_count' => 52, 'data_source' => 'Pendataan ulang kader (fiktif)']);
        expect(SimTargetEstimate::query()->count())->toBe(8)
            ->and(SimTargetEstimate::query()->where('sim_region_id', pkmRegion('DS-A')->id)->where('target_group', 'balita')->value('estimated_count'))->toBe(52)
            ->and(fn () => app(SaveTargetEstimate::class)->handle(['sim_region_id' => $region->id, 'target_group' => 'remaja', 'year' => 2027, 'estimated_count' => 10, 'data_source' => 'x']))
            ->toThrow(BusinessRuleException::class, 'kelompok sasaran');

        expect(Activity::query()->whereIn('event', ['puskesmas_profile_updated', 'region_created', 'network_unit_created', 'target_estimate_saved'])->count())->toBe(5);
    });
});

test('Penanggung Jawab Program menyusun program dan kamus indikator', function () {
    asSimRole($this->ws, SimRole::ProgramPic, function () {
        $program = app(SaveProgram::class)->handle([
            'code' => 'prg-02', 'name' => 'Pelayanan Kesehatan Lansia', 'cluster' => 'Klaster 3 – Usia Dewasa dan Lanjut Usia',
            'priority_problem' => 'Banyak lansia belum diperiksa rutin (fiktif).', 'target_group' => 'lansia',
            'region_ids' => [pkmRegion('DS-B')->id], 'activity_kinds' => "Senam lansia\nPemeriksaan kesehatan lansia",
            'pic_employee_id' => pkmEmployee('PKM-007')->id,
        ]);
        expect($program->code)->toBe('PRG-02')
            ->and(array_column($program->activity_kinds, 'code'))->toBe(['senam_lansia', 'pemeriksaan_kesehatan_lansia'])
            ->and($program->regionIds())->toBe([pkmRegion('DS-B')->id]);

        $indicator = app(SaveProgramIndicator::class)->handle($program, [
            'code' => 'IND-02', 'name' => 'Cakupan lansia diperiksa', 'numerator_definition' => 'Lansia diperiksa (orang)',
            'denominator_definition' => 'Sasaran lansia profil wilayah', 'denominator_source' => 'estimate',
            'counted_kinds' => ['pemeriksaan_kesehatan_lansia'], 'target_percent' => '70', 'verification_source' => 'Register posbindu (simulasi)',
        ]);
        expect($indicator->target_group)->toBe('lansia')
            ->and($indicator->pic_employee_id)->toBe(pkmEmployee('PKM-007')->id);

        // Wilayah program dibatasi: hanya Desa B, penyebut dari tabel sasaran (350).
        $result = app(CoverageCalculator::class)->calculate($indicator, CarbonImmutable::parse('2027-01-01'));
        expect(array_map(fn ($row) => [$row->region->code, $row->denominator], $result->rows))->toBe([['DS-B', 350]]);

        expect(fn () => app(SaveProgramIndicator::class)->handle($program, ['code' => 'IND-03', 'counted_kinds' => ['weighing']] + $indicator->only(['name', 'numerator_definition', 'denominator_definition', 'verification_source']) + ['denominator_source' => 'estimate', 'target_percent' => 70]))
            ->toThrow(BusinessRuleException::class, 'jenis kegiatan')
            ->and(fn () => app(SaveProgramIndicator::class)->handle($program, ['code' => 'IND-01', 'counted_kinds' => ['senam_lansia'], 'denominator_source' => 'estimate', 'target_percent' => 70] + $indicator->only(['name', 'numerator_definition', 'denominator_definition', 'verification_source'])))
            ->toThrow(BusinessRuleException::class, 'sudah dipakai')
            ->and(fn () => app(SaveProgram::class)->handle(['activity_kinds' => 'Senam lansia'] + $program->only(['code', 'name', 'cluster', 'priority_problem', 'target_group', 'pic_employee_id']), $program))
            ->toThrow(BusinessRuleException::class, 'tidak bisa dihapus')
            ->and(fn () => app(SaveProgram::class)->handle(['code' => 'PRG-03', 'cluster' => 'Klaster Bebas'] + $program->only(['name', 'priority_problem', 'target_group', 'pic_employee_id']) + ['activity_kinds' => 'Senam']))
            ->toThrow(BusinessRuleException::class, 'klaster');
    });
});

test('hak akses peran Puskesmas mengikuti pemisahan tugas', function () {
    $region = ['code' => 'DS-X', 'name' => 'Desa X', 'type' => 'village'];

    expect(fn () => asSimRole($this->ws, SimRole::ProgramPic, fn () => app(SaveRegion::class)->handle($region)))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($this->ws, SimRole::PuskesmasOfficer, fn () => app(DeactivateProgramTarget::class)->handle(pkmTarget('SAS-0101'), 'Data ganda sasaran')))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($this->ws, SimRole::DataManager, fn () => app(SaveProgram::class)->handle([])))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($this->ws, SimRole::PuskesmasHead, fn () => app(SaveProgramTarget::class)->handle([])))->toThrow(AuthorizationException::class);

    expect(SimRole::PuskesmasOfficer->can(SimAbility::RegisterVisit))->toBeTrue()
        ->and(SimRole::PuskesmasOfficer->unitCode())->toBe('U-06')
        ->and(SimRole::DataManager->can(SimAbility::ViewReports))->toBeTrue()
        ->and(SimRole::PuskesmasHead->can(SimAbility::ViewPuskesmas))->toBeTrue()
        ->and(SimRole::PuskesmasHead->can(SimAbility::ManagePrograms))->toBeFalse()
        ->and(SimAbility::ManagePrograms->module())->toBe('Puskesmas (U-06)');
});

test('tindakan Puskesmas ditolak di ruang rumah sakit', function () {
    $hospital = seededWorkspace('RS');

    expect(fn () => asSimRole($hospital, SimRole::DataManager, fn () => app(SaveRegion::class)->handle(['code' => 'DS-A', 'name' => 'Desa A', 'type' => 'village'])))
        ->toThrow(BusinessRuleException::class, 'ruang simulasi Puskesmas');

    inWorkspace($hospital, fn () => expect(SimRegion::query()->count())->toBe(0)
        ->and(Examiners::extraProfessions($hospital))->toBe([]));
});

test('petugas pemeriksa Puskesmas boleh bidan, sedangkan rumah sakit tetap dokter', function () {
    asSimRole($this->ws, SimRole::PuskesmasOfficer, function () {
        $kia = simUnit('POLI-KIA');
        $examiners = Examiners::constrain(SimEmployee::query(), $this->ws)->where('sim_service_unit_id', $kia->id)->orderBy('employee_number')->pluck('employee_number')->all();
        expect($examiners)->toBe(['PKM-004', 'PKM-005', 'PKM-006']); // nutrisionis PKM-008 tidak termasuk

        $visit = app(RegisterVisit::class)->handle(simPatient('SIM-000004'), $kia, simPayer('JKN'), pkmEmployee('PKM-004'));
        expect($visit->doctor->employee_number)->toBe('PKM-004')
            ->and($visit->sim_facility_id)->toBe(SimFacility::query()->value('id'));

        expect(fn () => app(RegisterVisit::class)->handle(simPatient('SIM-000006'), $kia, simPayer('JKN'), pkmEmployee('PKM-008')))
            ->toThrow(BusinessRuleException::class, 'bukan petugas pemeriksa');
    });
});

test('menu ruang Puskesmas menyembunyikan menu khusus rumah sakit', function () {
    $routes = fn (FacilityType $type) => collect(SimNavigation::for(app(SimGate::class), true, $type))->flatMap(fn ($group) => array_column($group['items'], 'route'))->all();

    $puskesmas = $routes(FacilityType::Puskesmas);
    expect($puskesmas)->toContain('sim.registration', 'sim.queue', 'sim.billing', 'sim.billing.cash', 'sim.reports.dashboard', 'sim.records', 'sim.master')
        ->not->toContain('sim.inpatient', 'sim.hr.employees', 'sim.logistics.items', 'sim.finance.budgets', 'sim.finance.reconciliation')
        ->and($routes(FacilityType::Hospital))->toContain('sim.inpatient', 'sim.hr.employees', 'sim.logistics.items', 'sim.finance.budgets');

    $lecturer = $this->ws->session->practicumClass->lecturer;
    $this->actingAs($lecturer)->get(route('sim.home', $this->ws))
        ->assertOk()
        ->assertSee('Selamat bertugas di Puskesmas Sukamaju')
        ->assertSee('logo-puskesmas-simulasi')
        ->assertSee('fasilitas-puskesmas')
        ->assertDontSee('Rawat Inap')
        ->assertDontSee('Logistik (U-05C)');
});

test('bukti praktik tetap utuh bila data dimuat awal Januari (bulan lalu di tahun sebelumnya)', function () {
    $this->travelTo(now()->setDate(2027, 1, 3)->setTime(8, 0));
    $workspace = puskesmasWorkspace('Januari');

    asSimRole($workspace, SimRole::DataManager, function () {
        expect(SimProgramActivity::query()->where('activity_number', 'KGT-0001')->value('held_on')->toDateString())->toBe('2026-12-05')
            ->and(pkmCoverage('2026-12-01'))->toBe(['DS-A' => [45, 50, 90.0], 'DS-B' => [33, 51, 64.7], 'total' => [78, 101, 77.2]]);
    });
});
