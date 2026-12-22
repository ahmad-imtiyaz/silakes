<?php

use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Simulation\CurrentWorkspace;
use App\Simulation\SimGate;
use Illuminate\Auth\Access\AuthorizationException;

it('melarang petugas loket membuka isi klinis RME (uji penerimaan U-02)', function () {
    expect(SimRole::FrontDesk->can(SimAbility::ViewClinicalContent))->toBeFalse()
        ->and(SimRole::Cashier->can(SimAbility::ViewClinicalContent))->toBeFalse()
        ->and(SimRole::CareProvider->can(SimAbility::ViewClinicalContent))->toBeTrue()
        ->and(SimRole::MedicalRecords->can(SimAbility::ViewClinicalContent))->toBeTrue()
        ->and(SimRole::Coder->can(SimAbility::ViewClinicalContent))->toBeTrue();
});

it('memberi setiap tindakan minimal satu peran pemegang', function () {
    foreach (SimAbility::cases() as $ability) {
        $holders = array_filter(SimRole::cases(), fn (SimRole $role) => $role->can($ability));

        expect($holders)->not->toBeEmpty("Tidak ada peran yang boleh {$ability->label()}");
    }
});

it('memisahkan tugas: pengode tidak memfinalisasi, kasir tidak mendaftarkan pasien', function () {
    expect(SimRole::Coder->can(SimAbility::VerifyRecord))->toBeFalse()
        ->and(SimRole::Cashier->can(SimAbility::RegisterPatient))->toBeFalse()
        ->and(SimRole::FrontDesk->can(SimAbility::RecordPayment))->toBeFalse();
});

it('memeriksa peran aktif lewat SimGate', function () {
    $workspace = createWorkspace();
    $gate = app(SimGate::class);

    app(CurrentWorkspace::class)->run($workspace, function () use ($gate) {
        expect($gate->allows(SimAbility::RegisterPatient))->toBeTrue()
            ->and($gate->allows(SimAbility::ViewClinicalContent))->toBeFalse();

        expect(fn () => $gate->authorize(SimAbility::ViewClinicalContent))
            ->toThrow(AuthorizationException::class, 'Peran Petugas Loket tidak berhak melihat isi klinis rekam medis.');
    }, SimRole::FrontDesk);
});

it('membuat dosen pengampu hanya bisa membaca', function () {
    $workspace = createWorkspace();
    $gate = app(SimGate::class);

    app(CurrentWorkspace::class)->run($workspace, function () use ($gate) {
        expect($gate->allows(SimAbility::ViewClinicalContent))->toBeTrue()
            ->and($gate->allows(SimAbility::ViewReports))->toBeTrue()
            ->and($gate->allows(SimAbility::RegisterPatient))->toBeFalse()
            ->and($gate->allows(SimAbility::VerifyRecord))->toBeFalse();
    }, supervisor: true);
});

it('menolak semua tindakan di luar workspace', function () {
    expect(app(SimGate::class)->allows(SimAbility::RegisterPatient))->toBeFalse();
});
