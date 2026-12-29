<?php

use App\Actions\Simulation\Hr\DecideJobDescription;
use App\Actions\Simulation\Hr\FinalizeWorkloadAnalysis;
use App\Actions\Simulation\Hr\RecordEmployeeDocument;
use App\Actions\Simulation\Hr\SaveEmployee;
use App\Actions\Simulation\Hr\SaveJobDescription;
use App\Actions\Simulation\Hr\SaveWorkloadAnalysis;
use App\Actions\Simulation\Hr\SubmitJobDescription;
use App\Actions\Simulation\Hr\VerifyEmployeeDocument;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Enums\EmployeeDocumentType;
use App\Enums\EmploymentType;
use App\Enums\JobDescriptionStatus;
use App\Enums\SimRole;
use App\Enums\VerificationStatus;
use App\Enums\WorkloadAnalysisStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuHrData;
use App\Simulation\Hr\DocumentState;
use App\Simulation\Hr\EmployeeDocuments;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\JobDescriptionState;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\Hr\WorkloadCase;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05A SDM, backend inti (langkah 17-2): pegawai & pusat biaya, dokumen & pengingat, uraian jabatan
 * berversi dengan persetujuan Pimpinan, analisis beban kerja pola ABK Kes.
 * Rancangan: docs/erd/13-u05a-sdm.md.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function hrEmployee(string $number): SimEmployee
{
    return SimEmployee::query()->where('employee_number', $number)->firstOrFail();
}

function hrUnit(string $code): SimServiceUnit
{
    return SimServiceUnit::query()->where('code', $code)->firstOrFail();
}

/**
 * Isian uraian jabatan Perekam Medis Pelaksana (bukti praktik "Susun uraian jabatan").
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function hrJobInput(array $overrides = []): array
{
    return $overrides + [
        'position' => 'Perekam Medis Pelaksana',
        'sim_service_unit_id' => hrUnit('RM')->id,
        'purpose' => 'Mengelola rekam medis pasien agar lengkap, akurat, dan aman (simulasi).',
        'duties' => "Menyediakan dan mengembalikan berkas rekam medis\nMelakukan assembling dan analisis kelengkapan\nMengode diagnosis dan tindakan",
        'responsibilities' => ['Kelengkapan dan keakuratan berkas', 'Kerahasiaan rekam medis'],
        'outputs' => ['Berkas rekam medis lengkap', 'Laporan kelengkapan bulanan'],
        'competencies' => ['Klasifikasi dan kodefikasi penyakit'],
        'qualifications' => ['D3 Rekam Medis dan Informasi Kesehatan', 'STR dan SIP perekam medis yang berlaku'],
        'effective_from' => '2027-03-01',
    ];
}

/**
 * Isian lembar ABK dari kasus latihan paket data.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function hrWorkloadInput(SimWorkspace $ws, array $overrides = []): array
{
    $case = inWorkspace($ws, fn () => WorkloadCase::for($ws));

    return array_replace($case->formData(), $overrides);
}

test('paket data memuat pegawai, pusat biaya, tarif lembur, dan aturan latihan SDM', function () {
    inWorkspace($this->ws, function () {
        expect(SimEmployee::query()->count())->toBe(29) // termasuk PGW-029 pegawai baru masa orientasi (U-05A pengembangan)
            ->and(SimEmployee::query()->where('is_active', true)->count())->toBe(28)
            ->and(hrEmployee('PGW-007')->costCenter->code)->toBe('PB-08') // perawat bangsal → Rawat Inap (ditulis di paket)
            ->and(hrEmployee('PGW-014')->costCenter->code)->toBe('PB-04') // perawat IGD → pusat biaya unit IGD
            ->and(hrEmployee('PGW-020')->costCenter->code)->toBe('PB-09')
            ->and((float) hrEmployee('PGW-014')->overtime_rate)->toBe(35000.0)
            ->and(hrEmployee('PGW-003')->employment_type)->toBe(EmploymentType::Partner)
            ->and(app(StaffCounter::class)->available(hrUnit('RM')->id, 'Perekam medis'))->toBe(3);

        $settings = HrSettings::for($this->ws);
        expect($settings->annualLeaveDays)->toBe(12)
            ->and($settings->reminderDays)->toBe(90)
            ->and($settings->requiresLicense('Perawat'))->toBeTrue()
            ->and($settings->requiresLicense('Administrasi keuangan'))->toBeFalse()
            ->and($settings->requiredDocuments('Perawat', EmploymentType::Contract))->toBe([EmployeeDocumentType::Diploma, EmployeeDocumentType::Str, EmployeeDocumentType::Sip, EmployeeDocumentType::Contract]);

        $job = SimJobDescription::query()->sole();
        expect($job->job_number)->toBe('UJ-0001')
            ->and($job->position)->toBe('Perawat Pelaksana IGD')
            ->and($job->status)->toBe(JobDescriptionStatus::Approved)
            ->and(app(JobDescriptionVersions::class)->states(collect([$job]))[$job->id])->toBe(JobDescriptionState::Current);
    });
});

test('jebakan expired_license: SIP PGW-017 kedaluwarsa masuk pengingat bersama dokumen yang segera berakhir', function () {
    inWorkspace($this->ws, function () {
        $reminders = app(EmployeeDocuments::class)->reminders(90);
        $labels = $reminders->map(fn (SimEmployeeDocument $d) => $d->employee->employee_number.' '.$d->name)->all();

        expect($labels[0])->toBe('PGW-017 SIP') // tanggal akhir paling dekat (sudah lewat)
            ->and($labels)->toContain('PGW-015 SIP', 'PGW-016 Sertifikat BTCLS', 'PGW-027 Kontrak kerja')
            ->and($reminders)->toHaveCount(4);

        $sip = $reminders->first();
        $states = app(EmployeeDocuments::class)->states(collect([$sip]), 90);
        expect($states[$sip->id])->toBe(DocumentState::Expired)
            ->and(app(EmployeeDocuments::class)->hasValid(hrEmployee('PGW-017'), EmployeeDocumentType::Sip, now()))->toBeFalse()
            ->and(app(EmployeeDocuments::class)->hasValid(hrEmployee('PGW-014'), EmployeeDocumentType::Sip, now()))->toBeTrue()
            ->and(app(EmployeeDocuments::class)->hasValid(hrEmployee('PGW-014'), EmployeeDocumentType::Certificate, now(), 'BTCLS'))->toBeTrue()
            // SIP PGW-021 belum diverifikasi → belum dianggap berlaku.
            ->and(app(EmployeeDocuments::class)->hasValid(hrEmployee('PGW-021'), EmployeeDocumentType::Sip, now()))->toBeFalse();

        $settings = HrSettings::for($this->ws);
        expect(app(EmployeeDocuments::class)->missingRequired(hrEmployee('PGW-019'), $settings))->toBe([EmployeeDocumentType::Contract])
            ->and(app(EmployeeDocuments::class)->missingRequired(hrEmployee('PGW-014'), $settings))->toBe([]);
    });

    expect(collect(rsuDataset()->traps)->firstWhere('key', 'expired_license')['employee_number'])->toBe('PGW-017');
});

test('pilihan dokter di pendaftaran hanya dokter, perawat IGD ditolak sebagai dokter kunjungan', function () {
    inWorkspace($this->ws, function () {
        $igd = hrUnit('IGD');
        expect(SimEmployee::query()->doctors()->where('sim_service_unit_id', $igd->id)->pluck('employee_number')->sort()->values()->all())
            ->toBe(['PGW-005', 'PGW-011', 'PGW-012']);
    });

    asSimRole($this->ws, SimRole::FrontDesk, function () {
        $patient = simPatient('SIM-000005');
        $payer = SimPayer::query()->where('code', 'UMUM')->firstOrFail();

        expect(fn () => app(RegisterVisit::class)->handle($patient, hrUnit('IGD'), $payer, hrEmployee('PGW-014')))
            ->toThrow(BusinessRuleException::class, 'bukan dokter');

        $visit = app(RegisterVisit::class)->handle($patient, hrUnit('IGD'), $payer, hrEmployee('PGW-011'));
        expect($visit->doctor_id)->toBe(hrEmployee('PGW-011')->id);
    });
});

test('Bagian SDM menambah dan mengubah pegawai; pusat biaya mengikuti unit, nomor & profesi diperiksa', function () {
    $employee = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SaveEmployee::class)->handle([
        'employee_number' => 'pgw-040',
        'name' => 'Rizky Maulana (fiktif)',
        'profession' => 'Perekam medis',
        'position' => 'Perekam Medis Pelaksana',
        'sim_service_unit_id' => hrUnit('RM')->id,
        'employment_type' => 'contract',
        'started_on' => '2027-02-01',
        'overtime_rate' => '30000',
    ]));

    inWorkspace($this->ws, function () use ($employee) {
        expect($employee->employee_number)->toBe('PGW-040')
            ->and($employee->costCenter->code)->toBe('PB-09')
            ->and($employee->is_active)->toBeTrue()
            ->and(app(StaffCounter::class)->available(hrUnit('RM')->id, 'Perekam medis'))->toBe(4);
    });

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($employee) {
        $base = ['name' => 'X (fiktif)', 'profession' => 'Perawat', 'sim_service_unit_id' => hrUnit('IGD')->id, 'employment_type' => 'permanent', 'started_on' => '2026-01-01'];

        expect(fn () => app(SaveEmployee::class)->handle($base + ['employee_number' => 'PGW-001']))->toThrow(BusinessRuleException::class, 'sudah dipakai')
            ->and(fn () => app(SaveEmployee::class)->handle(['employee_number' => 'PGW-030', 'profession' => 'Pilot'] + $base))->toThrow(BusinessRuleException::class, 'tidak ada di daftar profesi')
            ->and(fn () => app(SaveEmployee::class)->handle(['employee_number' => 'PGW-030', 'started_on' => '2027-03-01'] + $base))->toThrow(BusinessRuleException::class, 'masa depan');

        $updated = app(SaveEmployee::class)->handle([
            'employee_number' => 'PGW-040', 'name' => 'Rizky Maulana (fiktif)', 'profession' => 'Perekam medis', 'position' => 'Perekam Medis Pelaksana',
            'sim_service_unit_id' => hrUnit('RM')->id, 'sim_cost_center_id' => SimCostCenter::query()->where('code', 'PB-12')->value('id'),
            'employment_type' => 'contract', 'started_on' => '2027-02-01', 'is_active' => false,
        ], $employee);

        expect($updated->costCenter->code)->toBe('PB-12')
            ->and($updated->is_active)->toBeFalse()
            ->and(app(StaffCounter::class)->available(hrUnit('RM')->id, 'Perekam medis'))->toBe(3);
    });

    $log = Activity::query()->where('event', 'employee_updated')->sole();
    expect($log->properties['fields'])->toContain('sim_cost_center_id', 'is_active', 'overtime_rate');

    expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(SaveEmployee::class)->handle([], $employee)))
        ->toThrow(AuthorizationException::class);
});

test('dokumen pegawai: dicatat menunggu verifikasi, diverifikasi atau ditolak, dan SIP baru menggantikan yang kedaluwarsa', function () {
    asSimRole($this->ws, SimRole::HrOfficer, function () {
        $nurse = hrEmployee('PGW-017');

        expect(fn () => app(RecordEmployeeDocument::class)->handle($nurse, ['type' => 'sip', 'number' => 'SIP-BARU/017', 'issued_on' => '2027-02-14', 'expires_on' => '2027-02-01']))
            ->toThrow(BusinessRuleException::class, 'setelah tanggal terbit')
            ->and(fn () => app(RecordEmployeeDocument::class)->handle($nurse, ['type' => 'sip', 'number' => 'SIP-FIKTIF/RSSB/017', 'issued_on' => '2027-02-14']))
            ->toThrow(BusinessRuleException::class, 'sudah tercatat');

        $new = app(RecordEmployeeDocument::class)->handle($nurse, ['type' => 'sip', 'number' => 'SIP-BARU/017', 'issued_on' => '2027-02-14', 'expires_on' => '2032-02-14']);
        expect($new->name)->toBe('SIP')
            ->and($new->verification_status)->toBe(VerificationStatus::Pending)
            ->and(app(EmployeeDocuments::class)->hasValid($nurse, EmployeeDocumentType::Sip, now()))->toBeFalse();

        // SIP lama tidak diingatkan lagi karena sudah ada SIP pengganti.
        $labels = app(EmployeeDocuments::class)->reminders(90)->map(fn (SimEmployeeDocument $d) => $d->employee->employee_number.' '.$d->name)->all();
        expect($labels)->not->toContain('PGW-017 SIP');

        expect(fn () => app(VerifyEmployeeDocument::class)->reject($new, 'x'))->toThrow(BusinessRuleException::class, 'alasan');

        app(VerifyEmployeeDocument::class)->verify($new, 'Sesuai dokumen asli (simulasi)');
        expect($new->refresh()->verification_status)->toBe(VerificationStatus::Verified)
            ->and(app(EmployeeDocuments::class)->hasValid($nurse->refresh(), EmployeeDocumentType::Sip, now()))->toBeTrue()
            ->and(fn () => app(VerifyEmployeeDocument::class)->verify($new))->toThrow(BusinessRuleException::class, 'sudah Terverifikasi');

        $pending = SimEmployeeDocument::query()->whereHas('employee', fn ($q) => $q->where('employee_number', 'PGW-021'))->where('type', 'sip')->sole();
        app(VerifyEmployeeDocument::class)->reject($pending, 'Nomor SIP tidak terbaca (simulasi)');
        expect($pending->refresh()->verification_status)->toBe(VerificationStatus::Rejected)
            ->and(app(EmployeeDocuments::class)->missingRequired(hrEmployee('PGW-021'), HrSettings::for($this->ws)))->toBe([EmployeeDocumentType::Sip]);
    });

    expect(Activity::query()->where('event', 'employee_document_verified')->sole()->properties['sim_role'] ?? null)->toBe('hr_officer');
    expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(RecordEmployeeDocument::class)->handle(hrEmployee('PGW-001'), [])))
        ->toThrow(AuthorizationException::class);
});

test('uraian jabatan disusun Bagian SDM, diajukan, lalu disetujui Pimpinan dan tidak bisa diubah lagi', function () {
    $draft = asSimRole($this->ws, SimRole::HrOfficer, function () {
        expect(fn () => app(SaveJobDescription::class)->handle(hrJobInput(['outputs' => "\n  \n"])))->toThrow(BusinessRuleException::class, 'hasil kerja');

        $draft = app(SaveJobDescription::class)->handle(hrJobInput());
        expect($draft->job_number)->toBe('UJ-0002')
            ->and($draft->version)->toBe(1)
            ->and($draft->duties)->toHaveCount(3)
            ->and($draft->status)->toBe(JobDescriptionStatus::Draft);

        // Satu jabatan hanya punya satu versi yang sedang disusun.
        expect(fn () => app(SaveJobDescription::class)->handle(hrJobInput(['position' => 'perekam  medis pelaksana'])))
            ->toThrow(BusinessRuleException::class, 'belum disetujui (UJ-0002)');

        return app(SubmitJobDescription::class)->handle($draft);
    });

    expect(fn () => asSimRole($this->ws, SimRole::HrOfficer, fn () => app(DecideJobDescription::class)->approve($draft)))
        ->toThrow(AuthorizationException::class);

    $approved = asSimRole($this->ws, SimRole::Executive, fn () => app(DecideJobDescription::class)->approve($draft, 'Sesuai kebutuhan unit'));

    expect($approved->status)->toBe(JobDescriptionStatus::Approved)
        ->and($approved->decider_sim_role)->toBe('executive');

    inWorkspace($this->ws, function () use ($approved) {
        // Tanggal berlaku 1 Mar 2027: hari ini (15 Feb) masih "akan berlaku".
        expect(app(JobDescriptionVersions::class)->states(collect([$approved]))[$approved->id])->toBe(JobDescriptionState::Upcoming)
            ->and(app(JobDescriptionVersions::class)->states(collect([$approved]), now()->setDate(2027, 3, 1))[$approved->id])->toBe(JobDescriptionState::Current);
    });

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($approved) {
        expect(fn () => app(SaveJobDescription::class)->handle(hrJobInput(), $approved))->toThrow(BusinessRuleException::class, 'tidak bisa diubah')
            ->and(fn () => app(SaveJobDescription::class)->delete($approved))->toThrow(BusinessRuleException::class, 'tidak bisa dihapus');

        // Versi baru: isi disalin, tanggal berlaku setelah versi sebelumnya.
        $revision = app(SaveJobDescription::class)->revise($approved);
        expect($revision->version)->toBe(2)
            ->and($revision->effective_from->toDateString())->toBe('2027-03-02')
            ->and($revision->qualifications)->toBe($approved->qualifications)
            ->and(fn () => app(SaveJobDescription::class)->handle(hrJobInput(['effective_from' => '2027-03-01']), $revision))
            ->toThrow(BusinessRuleException::class, 'setelah tanggal berlaku versi sebelumnya');
    });

    expect(Activity::query()->where('event', 'job_description_approved')->sole()->properties['sim_role'] ?? null)->toBe('executive');
});

test('uraian jabatan yang ditolak wajib beralasan, lalu bisa diperbaiki dan diajukan lagi', function () {
    $submitted = asSimRole($this->ws, SimRole::HrOfficer, fn () => app(SubmitJobDescription::class)->handle(app(SaveJobDescription::class)->handle(hrJobInput())));

    asSimRole($this->ws, SimRole::Executive, function () use ($submitted) {
        expect(fn () => app(DecideJobDescription::class)->reject($submitted, ''))->toThrow(BusinessRuleException::class, 'alasan penolakan');
        app(DecideJobDescription::class)->reject($submitted, 'Kualifikasi pendidikan belum lengkap');
    });

    $fixed = asSimRole($this->ws, SimRole::HrOfficer, function () use ($submitted) {
        $fixed = app(SaveJobDescription::class)->handle(hrJobInput(['qualifications' => ['D3 RMIK', 'STR & SIP berlaku', 'Pengalaman 1 tahun']]), $submitted->refresh());
        expect($fixed->status)->toBe(JobDescriptionStatus::Draft)
            ->and($fixed->decision_note)->toBe('Kualifikasi pendidikan belum lengkap');

        return app(SubmitJobDescription::class)->handle($fixed);
    });

    expect($fixed->status)->toBe(JobDescriptionStatus::Submitted);
});

test('kasus latihan ABK pola ABK Kes: 79.200 menit, FTP 20%, STP 1,25, kebutuhan 5 orang', function () {
    $expected = RsuHrData::expectedResults()['workload'];
    $case = inWorkspace($this->ws, fn () => WorkloadCase::for($this->ws));
    $result = app(WorkloadCalculator::class)->calculate($case->assumptions, $case->activities);

    expect($case->unit?->code)->toBe('RM')
        ->and($case->year)->toBe(2027)
        ->and($result->availableDays)->toBe(220)
        ->and($result->availableMinutes)->toBe(79200.0)
        ->and(round($result->mainNeed, 2))->toBe($expected['main_need'])
        ->and(round($result->main[0]->standardWorkload ?? 0, 2))->toBe(15840.0) // SBK = 79.200 ÷ 5 menit
        ->and(round($result->main[0]->need ?? 0, 2))->toBe(2.0)
        ->and($result->supportMinutes)->toBe(15840.0)
        ->and(round($result->supportFactor, 4))->toBe($expected['support_factor'])
        ->and(round($result->supportStandard, 4))->toBe($expected['support_standard'])
        ->and($result->required)->toBe($expected['required'])
        ->and($result->requiredRounded)->toBe($expected['required_rounded'])
        ->and($result->gap(3))->toBe($expected['gap']);
});

test('lembar ABK disusun dari kasus latihan lalu difinalisasi: tersedia 3 perekam medis aktif, usulan tambah 2', function () {
    $analysis = asSimRole($this->ws, SimRole::HrOfficer, function () {
        $analysis = app(SaveWorkloadAnalysis::class)->handle(hrWorkloadInput($this->ws));
        expect($analysis->analysis_number)->toBe('ABK-0001')
            ->and($analysis->activities)->toHaveCount(5)
            ->and($analysis->status)->toBe(WorkloadAnalysisStatus::Draft);

        return app(FinalizeWorkloadAnalysis::class)->handle($analysis);
    });

    expect($analysis->status)->toBe(WorkloadAnalysisStatus::Final)
        ->and($analysis->required_staff)->toBe(5.0)
        ->and($analysis->available_staff)->toBe(3)
        ->and($analysis->proposed_change)->toBe(2);

    asSimRole($this->ws, SimRole::HrOfficer, function () use ($analysis) {
        expect(fn () => app(SaveWorkloadAnalysis::class)->handle(hrWorkloadInput($this->ws), $analysis))->toThrow(BusinessRuleException::class, 'sudah final')
            ->and(fn () => app(FinalizeWorkloadAnalysis::class)->handle($analysis))->toThrow(BusinessRuleException::class, 'sudah final');
    });

    $log = Activity::query()->where('event', 'workload_finalized')->sole();
    expect($log->properties['available'])->toBe(3)
        ->and($log->properties['gap'])->toBe(-2);
});

test('uji penerimaan U-05: kebutuhan tenaga dapat dihitung ulang setelah volume atau asumsi diubah', function () {
    $analysis = asSimRole($this->ws, SimRole::HrOfficer, function () {
        $input = hrWorkloadInput($this->ws);
        $analysis = app(SaveWorkloadAnalysis::class)->handle($input);

        // Volume penyediaan berkas naik menjadi 47.520 → beban pokok 396.000 menit = 5,00 × 1,25 = 6,25 → 6 orang.
        $input['activities'][0]['volume'] = '47520';

        return app(SaveWorkloadAnalysis::class)->handle($input, $analysis);
    });

    $calculator = app(WorkloadCalculator::class);
    $result = inWorkspace($this->ws, fn () => $calculator->forAnalysis($analysis->load('activities')));
    expect($result->required)->toBe(6.25)
        ->and($result->requiredRounded)->toBe(6);

    // Asumsi diubah: jam efektif 7 jam → WKT 92.400 menit.
    $assumptions = ['effective_hours_per_day' => 7.0] + $analysis->assumptions();
    $again = $calculator->calculate($assumptions, $analysis->activities->map(fn ($a) => ['kind' => $a->kind, 'name' => $a->name, 'volume' => $a->volume, 'minutes_per_unit' => $a->minutes_per_unit])->all());
    expect($again->availableMinutes)->toBe(92400.0)
        ->and($again->required)->toBe(round(396000 / 92400 / (1 - 15840 / 92400), 2));
});

test('lembar ABK yang tidak bisa dihitung ditolak, dan usulan beda hitungan wajib berketerangan', function () {
    asSimRole($this->ws, SimRole::HrOfficer, function () {
        $input = hrWorkloadInput($this->ws);

        expect(fn () => app(SaveWorkloadAnalysis::class)->handle(['holiday_days' => '250'] + $input))->toThrow(BusinessRuleException::class, 'Hari kerja tersedia')
            ->and(fn () => app(SaveWorkloadAnalysis::class)->handle(array_replace($input, ['activities' => [['kind' => 'support', 'name' => 'Rapat', 'volume' => '10', 'minutes_per_unit' => '60']]])))->toThrow(BusinessRuleException::class, 'kegiatan pokok')
            ->and(fn () => app(SaveWorkloadAnalysis::class)->handle(array_replace($input, ['activities' => [...$input['activities'], ['kind' => 'support', 'name' => 'Tugas lain', 'volume' => '1', 'minutes_per_unit' => '80000']]])))->toThrow(BusinessRuleException::class, 'FTP')
            ->and(fn () => app(SaveWorkloadAnalysis::class)->handle(['profession' => 'Astronot'] + $input))->toThrow(BusinessRuleException::class, 'daftar profesi');

        $analysis = app(SaveWorkloadAnalysis::class)->handle(['proposed_change' => '1'] + $input);
        expect(fn () => app(FinalizeWorkloadAnalysis::class)->handle($analysis))->toThrow(BusinessRuleException::class, 'berbeda dari hitungan (+2)');

        $analysis = app(SaveWorkloadAnalysis::class)->handle(['proposed_change' => '1', 'proposal_note' => 'Satu posisi diisi lewat alih tugas internal.'] + $input, $analysis);
        expect(app(FinalizeWorkloadAnalysis::class)->handle($analysis)->proposed_change)->toBe(1);
    });

    expect(fn () => asSimRole($this->ws, SimRole::UnitHead, fn () => app(SaveWorkloadAnalysis::class)->handle(hrWorkloadInput($this->ws))))
        ->toThrow(AuthorizationException::class)
        ->and(SimWorkloadAnalysis::query()->withoutGlobalScopes()->count())->toBe(1);
});
