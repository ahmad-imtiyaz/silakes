<?php

use App\Actions\Simulation\MedicalRecords\AccessClinicalContent;
use App\Actions\Simulation\MedicalRecords\AddRecordAddendum;
use App\Actions\Simulation\MedicalRecords\AssignRecordCode;
use App\Actions\Simulation\MedicalRecords\CheckRecordCompleteness;
use App\Actions\Simulation\MedicalRecords\FinalizeMedicalRecord;
use App\Actions\Simulation\MedicalRecords\RemoveRecordCode;
use App\Actions\Simulation\MedicalRecords\SaveRecordDraft;
use App\Actions\Simulation\MedicalRecords\SetPrimaryDiagnosis;
use App\Actions\Simulation\MedicalRecords\VerifyMedicalRecord;
use App\Actions\Simulation\MedicalRecords\VerifyRecordCode;
use App\Actions\Simulation\Registration\FinishVisit;
use App\Enums\BedStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\RecordAccessAction;
use App\Enums\SimRole;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\MedicalRecordForm;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);
    $this->ws = seededWorkspace();
});

/**
 * RME riwayat (dari paket data) milik pasien dengan No. RM tertentu.
 */
function historyRecord(SimWorkspace $ws, string $rm): SimMedicalRecord
{
    return inWorkspace($ws, fn () => SimMedicalRecord::query()
        ->whereHas('visit.patient', fn ($q) => $q->where('rm_number', $rm))
        ->with('visit.patient')
        ->sole());
}

function refCode(string $code): ReferenceCode
{
    return ReferenceCode::query()->where('code', $code)->firstOrFail();
}

/**
 * Semua butir cek kelengkapan ditandai "ada", kecuali yang disebut.
 *
 * @param  list<string>  $missing
 * @return array<string, bool>
 */
function checklistMarks(SimMedicalRecord $record, array $missing = []): array
{
    return collect(MedicalRecordForm::checklist($record->visit))
        ->map(fn ($label, $key) => ! in_array($key, $missing, true))
        ->all();
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function formWith(SimMedicalRecord $record, array $changes): array
{
    return [...($record->form ?? []), ...$changes];
}

describe('isi paket data untuk latihan U-02', function () {
    it('menyalin riwayat kunjungan lampau beserta RME-nya', function () {
        inWorkspace($this->ws, function () {
            // 6 kunjungan latihan U-02/U-05B + 7 kunjungan kasus klaim bulan lalu (U-05B).
            expect(SimVisit::query()->count())->toBe(13)
                ->and(SimMedicalRecord::query()->count())->toBe(13);

            // Tiga RME final di paket: SIM-000004 (dengan kode prosedur), SIM-000002 (latihan kasir),
            // dan SIM-000014 (tagihannya memuat jebakan pembayaran ganda U-05B).
            // Ditambah 6 RME final kasus klaim (SIM-000019 sengaja masih draf).
            expect(SimMedicalRecord::query()->where('status', MedicalRecordStatus::Final)->count())->toBe(9);
            $final = SimMedicalRecord::query()->where('status', MedicalRecordStatus::Final)->whereRelation('visit.patient', 'rm_number', 'SIM-000004')->sole();
            expect($final->visit->patient->rm_number)->toBe('SIM-000004')
                ->and($final->codes()->count())->toBe(2)
                ->and($final->codes()->where('is_primary', true)->sole()->referenceCode->code)->toBe('I10');

            // Riwayat rawat inap tidak menahan tempat tidur.
            $inpatient = simPatient('SIM-000003')->visits()->sole();
            expect($inpatient->admission->discharged_at)->not->toBeNull()
                ->and(SimBed::query()->where('code', 'MLT-04')->sole()->status)->toBe(BedStatus::Available)
                ->and(simPatient('SIM-000003')->recordFile->last_activity_at)->not->toBeNull();
        });
    });

    it('menyimpan kunci jawaban U-02 di expected_results', function () {
        $expected = RsuSehatBersamaDataset::expectedResults()['U-02'];

        expect($expected['incomplete_record_rm'])->toBe('SIM-000003')
            ->and($expected['practice_codes']['SIM-000013'])->toBe('A09');
    });
});

describe('uji penerimaan U-02', function () {
    it('menjalankan bukti praktik: lengkapi RME, cek kelengkapan, kode, finalisasi, lalu adendum', function () {
        $record = historyRecord($this->ws, 'SIM-000013');

        // Petugas pelayanan melengkapi draf yang belum selesai.
        asSimRole($this->ws, SimRole::CareProvider, fn () => app(SaveRecordDraft::class)->handle($record->visit, formWith($record, [
            'examination' => 'Keadaan umum baik (teks latihan).',
            'diagnosis_text' => 'Diare (teks latihan).',
            'procedure_text' => 'Pemeriksaan fisik umum.',
            'plan' => 'Edukasi minum cukup (teks latihan).',
            'signed' => true,
        ])));

        $this->travelTo(now()->addMinute());
        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(CheckRecordCompleteness::class)->handle($record->refresh(), checklistMarks($record)));

        asSimRole($this->ws, SimRole::Coder, function () use ($record) {
            app(AssignRecordCode::class)->handle($record, refCode('A09'));
            app(AssignRecordCode::class)->handle($record, refCode('89.7'));
        });

        asSimRole($this->ws, SimRole::MedicalRecords, function () use ($record) {
            foreach ($record->codes as $code) {
                app(VerifyRecordCode::class)->handle($code, true);
            }
            app(VerifyMedicalRecord::class)->handle($record);
            app(FinalizeMedicalRecord::class)->handle($record);
        });

        expect($record->refresh()->status)->toBe(MedicalRecordStatus::Final)
            ->and($record->finalized_at)->not->toBeNull()
            ->and($record->codes()->where('is_primary', true)->sole()->referenceCode->code)->toBe('A09');

        // Setelah final, isi tidak bisa diubah langsung ...
        expect(fn () => asSimRole($this->ws, SimRole::CareProvider, fn () => app(SaveRecordDraft::class)->handle($record->visit, formWith($record, ['plan' => 'Ubah langsung']))))
            ->toThrow(BusinessRuleException::class);

        // ... koreksinya menghasilkan adendum dengan versi lama tersimpan.
        $addendum = asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddRecordAddendum::class)->handle(
            $record,
            formWith($record, ['plan' => 'Edukasi minum cukup; kontrol 3 hari (teks latihan).']),
            'Rencana kontrol belum tertulis',
        ));

        expect($record->refresh()->version)->toBe(2)
            ->and($record->field('plan'))->toBe('Edukasi minum cukup; kontrol 3 hari (teks latihan).')
            ->and($addendum->version_number)->toBe(2)
            ->and($addendum->previous_form['plan'])->toBe('Edukasi minum cukup (teks latihan).')
            ->and(array_keys($addendum->changes))->toBe(['plan'])
            ->and($addendum->author_sim_role)->toBe(SimRole::CareProvider)
            ->and(Activity::query()->where('event', 'record_addendum_added')->sole()->properties['reason'])->toBe('Rencana kontrol belum tertulis');
    });

    it('menolak petugas loket membuka isi klinis dan tetap mencatat percobaannya', function () {
        $record = historyRecord($this->ws, 'SIM-000004');

        $allowed = asSimRole($this->ws, SimRole::FrontDesk, fn () => app(AccessClinicalContent::class)->attempt($record));
        expect($allowed)->toBeFalse();

        expect(fn () => asSimRole($this->ws, SimRole::FrontDesk, fn () => app(AccessClinicalContent::class)->authorize($record)))
            ->toThrow(AuthorizationException::class, 'Petugas Loket tidak berhak melihat isi klinis rekam medis.');

        inWorkspace($this->ws, function () use ($record) {
            $denied = SimRecordAccessLog::query()->where('sim_medical_record_id', $record->id)->where('was_allowed', false)->get();

            expect($denied)->toHaveCount(2)
                ->and($denied->first()->sim_role)->toBe(SimRole::FrontDesk->value)
                ->and($denied->first()->roleLabel())->toBe('Petugas Loket');
        });
    });

    it('mengizinkan peran rekam medis, pengodean, pelayanan, dan dosen pengampu membaca isi klinis', function (?SimRole $role) {
        $record = historyRecord($this->ws, 'SIM-000004');

        $allowed = $role === null
            ? app(CurrentWorkspace::class)->run($this->ws, fn () => app(AccessClinicalContent::class)->attempt($record), supervisor: true)
            : asSimRole($this->ws, $role, fn () => app(AccessClinicalContent::class)->attempt($record));

        expect($allowed)->toBeTrue();

        $log = inWorkspace($this->ws, fn () => SimRecordAccessLog::query()->latest('id')->first());
        expect($log->was_allowed)->toBeTrue()
            ->and($log->action)->toBe(RecordAccessAction::View)
            ->and($log->sim_role)->toBe($role->value ?? AccessClinicalContent::SUPERVISOR_ROLE);
    })->with([
        'rekam medis' => [SimRole::MedicalRecords],
        'pengodean' => [SimRole::Coder],
        'pelayanan' => [SimRole::CareProvider],
        'dosen pengampu' => [null],
    ]);
});

describe('jebakan berkas tidak lengkap (SIM-000003)', function () {
    it('mengembalikan RME ke petugas pelayanan lalu bisa diverifikasi setelah dilengkapi', function () {
        $record = historyRecord($this->ws, 'SIM-000003');

        expect(array_keys(MedicalRecordForm::checklist($record->visit)))->toContain('discharge_summary');

        $check = asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(CheckRecordCompleteness::class)->handle(
            $record,
            checklistMarks($record, missing: ['signature']),
            'Belum ada pengesahan petugas',
        ));

        expect($check->is_complete)->toBeFalse()
            ->and($check->returned_to_sim_role)->toBe(SimRole::CareProvider)
            ->and($record->refresh()->status)->toBe(MedicalRecordStatus::Draft);

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyMedicalRecord::class)->handle($record)))
            ->toThrow(BusinessRuleException::class, 'Lakukan cek kelengkapan dulu');

        $this->travelTo(now()->addMinute());
        asSimRole($this->ws, SimRole::CareProvider, fn () => app(SaveRecordDraft::class)->handle($record->visit, formWith($record, ['signed' => true])));

        // Cek lama tidak berlaku lagi karena RME sudah berubah.
        $this->travelTo(now()->addMinute());
        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(CheckRecordCompleteness::class)->handle($record->refresh(), checklistMarks($record)));
        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyMedicalRecord::class)->handle($record));

        expect($record->refresh()->status)->toBe(MedicalRecordStatus::Verified);
    });

    it('meminta catatan bila RME dinyatakan tidak lengkap', function () {
        $record = historyRecord($this->ws, 'SIM-000003');

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(CheckRecordCompleteness::class)->handle($record, checklistMarks($record, ['signature']))))
            ->toThrow(BusinessRuleException::class, 'catatan kekurangan');
    });

    it('meminta cek ulang bila RME diubah setelah dinyatakan lengkap', function () {
        $record = historyRecord($this->ws, 'SIM-000001');

        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(CheckRecordCompleteness::class)->handle($record, checklistMarks($record)));

        $this->travelTo(now()->addMinute());
        asSimRole($this->ws, SimRole::CareProvider, fn () => app(SaveRecordDraft::class)->handle($record->visit, formWith($record, ['plan' => 'Diubah setelah dicek'])));

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyMedicalRecord::class)->handle($record->refresh())))
            ->toThrow(BusinessRuleException::class, 'Cek ulang');
    });
});

describe('aturan pengodean dan finalisasi', function () {
    beforeEach(function () {
        $this->record = historyRecord($this->ws, 'SIM-000001');
        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            app(CheckRecordCompleteness::class)->handle($this->record, checklistMarks($this->record));
            app(VerifyMedicalRecord::class)->handle($this->record);
        });
    });

    it('menolak finalisasi tanpa diagnosis utama', function () {
        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(FinalizeMedicalRecord::class)->handle($this->record)))
            ->toThrow(BusinessRuleException::class, 'diagnosis utama');
    });

    it('menolak finalisasi selama ada kode yang belum diperiksa atau ditolak', function () {
        $code = asSimRole($this->ws, SimRole::Coder, fn () => app(AssignRecordCode::class)->handle($this->record, refCode('J18.9')));

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(FinalizeMedicalRecord::class)->handle($this->record)))
            ->toThrow(BusinessRuleException::class, 'belum diperiksa');

        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyRecordCode::class)->handle($code, false));

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(FinalizeMedicalRecord::class)->handle($this->record)))
            ->toThrow(BusinessRuleException::class, 'ditolak');

        // Kode yang ditolak diganti dengan kode yang benar.
        asSimRole($this->ws, SimRole::Coder, function () use ($code) {
            app(RemoveRecordCode::class)->handle($code);
            app(AssignRecordCode::class)->handle($this->record, refCode('J06.9'));
        });

        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            app(VerifyRecordCode::class)->handle($this->record->codes()->sole(), true);
            app(FinalizeMedicalRecord::class)->handle($this->record);
        });

        expect($this->record->refresh()->status)->toBe(MedicalRecordStatus::Final);
    });

    it('menjaga hanya satu diagnosis utama per RME', function () {
        asSimRole($this->ws, SimRole::Coder, function () {
            $first = app(AssignRecordCode::class)->handle($this->record, refCode('J06.9'));
            $second = app(AssignRecordCode::class)->handle($this->record, refCode('R50.9'));
            $procedure = app(AssignRecordCode::class)->handle($this->record, refCode('89.7'), primary: true);

            expect($first->refresh()->is_primary)->toBeTrue()
                ->and($second->refresh()->is_primary)->toBeFalse()
                ->and($procedure->refresh()->is_primary)->toBeFalse();

            app(SetPrimaryDiagnosis::class)->handle($second);

            expect($this->record->codes()->where('is_primary', true)->sole()->id)->toBe($second->id);
            expect(fn () => app(SetPrimaryDiagnosis::class)->handle($procedure))->toThrow(BusinessRuleException::class);
            expect(fn () => app(AssignRecordCode::class)->handle($this->record, refCode('J06.9')))->toThrow(BusinessRuleException::class, 'sudah ada');
        });
    });

    it('membatasi tindakan sesuai peran simulasi', function () {
        expect(fn () => asSimRole($this->ws, SimRole::Coder, fn () => app(VerifyRecordCode::class)->handle(
            app(AssignRecordCode::class)->handle($this->record, refCode('J06.9')),
            true,
        )))->toThrow(AuthorizationException::class);

        expect(fn () => asSimRole($this->ws, SimRole::CareProvider, fn () => app(FinalizeMedicalRecord::class)->handle($this->record)))
            ->toThrow(AuthorizationException::class);

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(AssignRecordCode::class)->handle($this->record, refCode('J06.9'))))
            ->toThrow(AuthorizationException::class);
    });

    it('menolak adendum untuk RME yang belum final', function () {
        expect(fn () => asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddRecordAddendum::class)->handle($this->record, formWith($this->record, ['plan' => 'x']), 'alasan')))
            ->toThrow(BusinessRuleException::class, 'sudah final');
    });
});

describe('adendum pada RME final', function () {
    it('mewajibkan alasan dan perubahan isi', function () {
        $record = historyRecord($this->ws, 'SIM-000004');

        asSimRole($this->ws, SimRole::MedicalRecords, function () use ($record) {
            expect(fn () => app(AddRecordAddendum::class)->handle($record, formWith($record, ['plan' => 'Baru']), '  '))
                ->toThrow(BusinessRuleException::class, 'Alasan');

            expect(fn () => app(AddRecordAddendum::class)->handle($record, $record->form, 'Tidak ada yang berubah'))
                ->toThrow(BusinessRuleException::class, 'Tidak ada isian');
        });

        expect($record->refresh()->version)->toBe(1)
            ->and($record->codes()->where('verification_status', VerificationStatus::Verified)->count())->toBe(2);
    });

    it('menolak petugas pengodean menulis adendum', function () {
        $record = historyRecord($this->ws, 'SIM-000004');

        expect(fn () => asSimRole($this->ws, SimRole::Coder, fn () => app(AddRecordAddendum::class)->handle($record, formWith($record, ['plan' => 'Baru']), 'alasan')))
            ->toThrow(AuthorizationException::class);
    });
});

describe('RME dari kunjungan baru (alur U-01 → U-02)', function () {
    it('membuat RME draf saat petugas pelayanan pertama kali menyimpan formulir', function () {
        $visit = registerAndStart($this->ws, 'SIM-000007');

        $record = asSimRole($this->ws, SimRole::CareProvider, fn () => app(SaveRecordDraft::class)->handle($visit, [
            'complaint' => 'Nyeri ulu hati sejak kemarin (fiktif).',
            'unknown_field' => 'diabaikan',
        ]));

        expect($record->status)->toBe(MedicalRecordStatus::Draft)
            ->and($record->field('complaint'))->toBe('Nyeri ulu hati sejak kemarin (fiktif).')
            ->and($record->form)->not->toHaveKey('unknown_field')
            ->and($record->form)->not->toHaveKey('discharge_summary'); // rawat jalan

        // Verifikasi menunggu kunjungan selesai.
        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(CheckRecordCompleteness::class)->handle($record, checklistMarks($record)));
        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyMedicalRecord::class)->handle($record)))
            ->toThrow(BusinessRuleException::class, 'kunjungan selesai');

        asSimRole($this->ws, SimRole::CareProvider, fn () => app(FinishVisit::class)->handle($visit));
        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyMedicalRecord::class)->handle($record->refresh()));

        expect($record->refresh()->status)->toBe(MedicalRecordStatus::Verified);
    });

    it('menolak petugas loket mengisi RME', function () {
        $visit = registerAndStart($this->ws, 'SIM-000007');

        expect(fn () => asSimRole($this->ws, SimRole::FrontDesk, fn () => app(SaveRecordDraft::class)->handle($visit, ['complaint' => 'x'])))
            ->toThrow(AuthorizationException::class);
    });
});
