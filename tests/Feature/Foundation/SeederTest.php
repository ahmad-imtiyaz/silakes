<?php

use App\Enums\AppRole;
use App\Enums\FacilityType;
use App\Enums\ScenarioStatus;
use App\Models\ChecklistTemplate;
use App\Models\Course;
use App\Models\InventoryItem;
use App\Models\PracticumClass;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\SimDataset;
use App\Models\Unit;
use App\Models\User;
use App\Simulation\Datasets\PuskesmasSukamajuDataset;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('mengisi data dasar sesuai Panduan', function () {
    expect(Unit::query()->count())->toBe(6)
        ->and(Course::query()->count())->toBe(12)
        ->and(ChecklistTemplate::query()->count())->toBe(3)
        ->and(InventoryItem::query()->count())->toBe(48);

    // Bab 6.3: Manajemen Rumah Sakit → U-01, U-04, U-05.
    expect(Course::query()->where('name', 'Manajemen Rumah Sakit')->first()->units->pluck('code')->sort()->values()->all())
        ->toBe(['U-01', 'U-04', 'U-05']);

    // Kode inventaris berformat Lampiran 2 / AGENT.md: U01-001.
    expect(InventoryItem::query()->pluck('code')->every(fn (string $code) => preg_match('/^U0[1-6]-\d{3}$/', $code) === 1))->toBeTrue();
});

it('aman dijalankan dua kali tanpa data ganda', function () {
    $before = [User::query()->count(), InventoryItem::query()->count(), Scenario::query()->count(), Rubric::query()->count()];

    $this->seed(DatabaseSeeder::class);

    expect([User::query()->count(), InventoryItem::query()->count(), Scenario::query()->count(), Rubric::query()->count()])->toBe($before);
});

it('hanya memakai identitas fiktif di paket data simulasi', function () {
    $payload = SimDataset::query()->where('name', RsuSehatBersamaDataset::NAME)->firstOrFail()->payload;

    expect($payload['label'])->toBe('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->and($payload['patients'])->toHaveCount(20);

    foreach ($payload['patients'] as $patient) {
        expect($patient['rm_number'])->toStartWith('SIM-')
            ->and($patient['nik'])->toStartWith('9999')->toHaveLength(16);

        if ($patient['jkn_number'] !== null) {
            expect($patient['jkn_number'])->toStartWith('9999');
        }
    }
});

it('menyusun kunci tagihan yang cocok dengan tarif paket data', function () {
    $payload = RsuSehatBersamaDataset::payload();
    $tariff = fn (string $service, ?string $class = null) => collect($payload['tariffs'])
        ->first(fn (array $t) => $t['service'] === $service && ($t['bed_class'] ?? null) === $class)['amount'];

    $expected = RsuSehatBersamaDataset::expectedResults()['U-05B'];

    expect($tariff('REG') + $tariff('KONS-UMUM') + $tariff('LAB-DL'))->toBe($expected['example_outpatient_bill']['total'])
        ->and($tariff('REG') + $tariff('IGD-TRIASE') + $tariff('ADM-RI') + 3 * $tariff('KMR', 'class_3'))->toBe($expected['example_inpatient_bill']['total']);
});

it('membuat akun demo dengan peran yang benar', function () {
    expect(User::role(AppRole::Mahasiswa->value)->count())->toBe(40)
        ->and(User::role(AppRole::Dosen->value)->count())->toBe(4) // 3 dosen + kepala lab
        ->and(User::query()->where('email', 'kepala.lab@silakes.test')->first()->hasAllRoles([AppRole::KepalaLab->value, AppRole::Dosen->value]))->toBeTrue()
        ->and(User::query()->whereNotNull('nim')->pluck('nim')->every(fn (string $nim) => str_starts_with($nim, '99')))->toBeTrue();
});

it('membuat kelas, kelompok, dan skenario terbit dengan rubrik salinan berbobot 100', function () {
    // Tahap 1: 4A (ADK-202), 4B (ADK-203), 4B (ADK-204); Tahap 2: 4A (ADK-208, ADK-207, ADK-206), 4B (ADK-209); Tahap 3: 4B (ADK-205).
    expect(PracticumClass::query()->count())->toBe(8);

    foreach (PracticumClass::query()->with('groups.members')->get() as $class) {
        expect($class->groups)->toHaveCount(4)
            ->and($class->groups->sum(fn ($group) => $group->members->count()))->toBe(20);
    }

    $scenarios = Scenario::query()->with(['rubric.criteria', 'steps'])->get();

    expect($scenarios)->toHaveCount(9);

    $puskesmas = Scenario::query()->with('dataset')->where('title', 'like', 'Program gizi balita%')->sole();
    expect($puskesmas->dataset->name)->toBe(PuskesmasSukamajuDataset::NAME)
        ->and($puskesmas->facility_type)->toBe(FacilityType::Puskesmas);

    foreach ($scenarios as $scenario) {
        expect($scenario->status)->toBe(ScenarioStatus::Published)
            ->and($scenario->rubric->is_template)->toBeFalse()
            ->and((float) $scenario->rubric->criteria->sum('weight'))->toBe(100.0)
            ->and($scenario->steps)->not->toBeEmpty();
    }
});
