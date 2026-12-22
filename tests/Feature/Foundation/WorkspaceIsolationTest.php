<?php

use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Enums\FacilityType;
use App\Enums\PayerType;
use App\Enums\ServiceUnitType;
use App\Enums\Sex;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimWard;
use App\Models\SimWorkspace;
use Illuminate\Database\UniqueConstraintViolationException;

/*
 * Fondasi sandbox: setiap kelompok punya "fotokopian rumah sakit" sendiri.
 */

/**
 * Isi workspace dengan rumah sakit mini: satu poli, satu penjamin, satu bangsal + tempat tidur.
 *
 * @return array{facility: SimFacility, clinic: SimServiceUnit, payer: SimPayer, bed: SimBed}
 */
function seedMiniHospital(SimWorkspace $workspace): array
{
    return inWorkspace($workspace, function () {
        $facility = SimFacility::query()->create(['type' => FacilityType::Hospital, 'code' => 'RSSB', 'name' => 'RSU Sehat Bersama']);
        $clinic = SimServiceUnit::query()->create(['sim_facility_id' => $facility->id, 'code' => 'POLI-UMUM', 'name' => 'Poli Umum', 'type' => ServiceUnitType::OutpatientClinic]);
        $payer = SimPayer::query()->create(['code' => 'UMUM', 'name' => 'Umum', 'type' => PayerType::SelfPay]);
        $ward = SimWard::query()->create(['sim_facility_id' => $facility->id, 'code' => 'MLT', 'name' => 'Melati']);
        $bed = SimBed::query()->create(['sim_ward_id' => $ward->id, 'code' => 'MLT-01', 'bed_class' => BedClass::Class3, 'status' => BedStatus::Available]);

        return compact('facility', 'clinic', 'payer', 'bed');
    });
}

function createPatient(string $rm, string $name): SimPatient
{
    return SimPatient::query()->create([
        'rm_number' => $rm,
        'name' => $name,
        'nik' => '9999000000000001',
        'birth_date' => '1990-01-01',
        'sex' => Sex::Female,
    ]);
}

function createInpatientVisit(array $hospital, SimPatient $patient, string $number): SimVisit
{
    return SimVisit::query()->create([
        'visit_number' => $number,
        'sim_patient_id' => $patient->id,
        'sim_facility_id' => $hospital['facility']->id,
        'sim_service_unit_id' => $hospital['clinic']->id,
        'sim_payer_id' => $hospital['payer']->id,
        'visit_type' => VisitType::Inpatient,
        'status' => VisitStatus::InService,
        'registered_at' => now(),
    ]);
}

it('hanya menampilkan data milik workspace yang sedang dibuka', function () {
    $groupA = createWorkspace('A');
    $groupB = createWorkspace('B');

    inWorkspace($groupA, fn () => createPatient('SIM-000001', 'Pasien Kelompok A'));
    inWorkspace($groupB, fn () => createPatient('SIM-000001', 'Pasien Kelompok B'));

    expect(inWorkspace($groupA, fn () => SimPatient::query()->pluck('name')->all()))->toBe(['Pasien Kelompok A'])
        ->and(inWorkspace($groupB, fn () => SimPatient::query()->pluck('name')->all()))->toBe(['Pasien Kelompok B']);
});

it('mengizinkan nomor RM yang sama di workspace berbeda, tapi tidak di workspace yang sama', function () {
    $groupA = createWorkspace('A');
    $groupB = createWorkspace('B');

    inWorkspace($groupA, fn () => createPatient('SIM-000001', 'Ani'));
    inWorkspace($groupB, fn () => createPatient('SIM-000001', 'Budi'));

    expect(fn () => inWorkspace($groupA, fn () => createPatient('SIM-000001', 'Citra')))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('otomatis mengisi sim_workspace_id untuk data baru', function () {
    $workspace = createWorkspace();

    $patient = inWorkspace($workspace, fn () => createPatient('SIM-000010', 'Dewi'));

    expect($patient->sim_workspace_id)->toBe($workspace->id)
        ->and($patient->workspace->is($workspace))->toBeTrue();
});

it('menolak membuat data simulasi di luar workspace', function () {
    expect(fn () => createPatient('SIM-000099', 'Tanpa Workspace'))
        ->toThrow(LogicException::class);
});

it('bisa membaca workspace tertentu secara eksplisit dengan forWorkspace', function () {
    $groupA = createWorkspace('A');
    $groupB = createWorkspace('B');

    inWorkspace($groupA, fn () => createPatient('SIM-000001', 'Ani'));
    inWorkspace($groupB, fn () => createPatient('SIM-000001', 'Budi'));

    // Halaman dosen: tidak ada workspace aktif, tapi memilih workspace secara eksplisit.
    expect(SimPatient::query()->forWorkspace($groupB)->pluck('name')->all())->toBe(['Budi']);

    // forWorkspace juga mengabaikan workspace aktif yang berbeda.
    expect(inWorkspace($groupA, fn () => SimPatient::query()->forWorkspace($groupB)->count()))->toBe(1);
});

it('menolak satu tempat tidur dipakai dua episode rawat inap aktif', function () {
    $workspace = createWorkspace();
    $hospital = seedMiniHospital($workspace);

    inWorkspace($workspace, function () use ($hospital) {
        $first = SimAdmission::query()->create([
            'sim_visit_id' => createInpatientVisit($hospital, createPatient('SIM-000001', 'Ani'), 'KJ-0001')->id,
            'admitted_at' => now(),
        ]);
        $second = SimAdmission::query()->create([
            'sim_visit_id' => createInpatientVisit($hospital, createPatient('SIM-000002', 'Budi'), 'KJ-0002')->id,
            'admitted_at' => now(),
        ]);

        SimBedOccupancy::query()->create(['sim_admission_id' => $first->id, 'sim_bed_id' => $hospital['bed']->id, 'from_at' => now()]);

        expect(fn () => SimBedOccupancy::query()->create(['sim_admission_id' => $second->id, 'sim_bed_id' => $hospital['bed']->id, 'from_at' => now()]))
            ->toThrow(UniqueConstraintViolationException::class);
    });
});

it('mengizinkan tempat tidur dipakai lagi setelah pasien sebelumnya keluar', function () {
    $workspace = createWorkspace();
    $hospital = seedMiniHospital($workspace);

    inWorkspace($workspace, function () use ($hospital) {
        $first = SimAdmission::query()->create([
            'sim_visit_id' => createInpatientVisit($hospital, createPatient('SIM-000001', 'Ani'), 'KJ-0001')->id,
            'admitted_at' => now()->subDays(3),
        ]);
        $second = SimAdmission::query()->create([
            'sim_visit_id' => createInpatientVisit($hospital, createPatient('SIM-000002', 'Budi'), 'KJ-0002')->id,
            'admitted_at' => now(),
        ]);

        $old = SimBedOccupancy::query()->create(['sim_admission_id' => $first->id, 'sim_bed_id' => $hospital['bed']->id, 'from_at' => now()->subDays(3)]);
        $old->update(['to_at' => now()->subHour()]);

        SimBedOccupancy::query()->create(['sim_admission_id' => $second->id, 'sim_bed_id' => $hospital['bed']->id, 'from_at' => now()]);

        expect($hospital['bed']->occupancies()->count())->toBe(2)
            ->and($hospital['bed']->activeOccupancy->sim_admission_id)->toBe($second->id);
    });
});

it('menghubungkan kunjungan ke pasien, poli, dan penjamin lewat relasi', function () {
    $workspace = createWorkspace();
    $hospital = seedMiniHospital($workspace);

    inWorkspace($workspace, function () use ($hospital) {
        $patient = createPatient('SIM-000001', 'Ani');
        $visit = createInpatientVisit($hospital, $patient, 'KJ-0001');

        expect($visit->patient->is($patient))->toBeTrue()
            ->and($visit->serviceUnit->name)->toBe('Poli Umum')
            ->and($visit->payer->type)->toBe(PayerType::SelfPay)
            ->and($visit->status)->toBe(VisitStatus::InService)
            ->and($visit->status->label())->toBe('Dilayani')
            ->and($patient->visits)->toHaveCount(1);
    });
});
