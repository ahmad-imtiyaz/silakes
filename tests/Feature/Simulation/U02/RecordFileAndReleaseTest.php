<?php

use App\Actions\Simulation\MedicalRecords\DecideReleaseRequest;
use App\Actions\Simulation\MedicalRecords\LendRecordFile;
use App\Actions\Simulation\MedicalRecords\ReleaseRecordCopy;
use App\Actions\Simulation\MedicalRecords\RequestRecordRelease;
use App\Actions\Simulation\MedicalRecords\ReturnRecordFile;
use App\Enums\MedicalRecordStatus;
use App\Enums\RecordAccessAction;
use App\Enums\ReleaseRequestStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Models\Simulation\SimRecordFile;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->ws = seededWorkspace();
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
});

function recordFile(string $rm): SimRecordFile
{
    return SimRecordFile::query()->whereRelation('patient', 'rm_number', $rm)->sole();
}

function finalRecord(): SimMedicalRecord
{
    return SimMedicalRecord::query()->where('status', MedicalRecordStatus::Final)->whereRelation('visit.patient', 'rm_number', 'SIM-000004')->sole();
}

describe('berkas fisik dan tracer', function () {
    it('meminjamkan berkas ke unit lalu mengembalikannya ke rak', function () {
        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            $file = recordFile('SIM-000007');
            $loan = app(LendRecordFile::class)->handle($file, simUnit('POLI-UMUM'), 'Sinta Maharani (fiktif)', now()->addDay(), 'Kontrol poli');

            expect($file->activeLoan()->sole()->id)->toBe($loan->id)
                ->and($loan->isOverdue())->toBeFalse();

            // Satu berkas tidak bisa dipinjam dua unit sekaligus.
            expect(fn () => app(LendRecordFile::class)->handle($file, simUnit('IGD'), 'Petugas IGD', now()->addDay()))
                ->toThrow(BusinessRuleException::class, 'sedang dipinjam Poli Umum');

            app(ReturnRecordFile::class)->handle($loan);

            expect($file->activeLoan()->exists())->toBeFalse()
                ->and($loan->refresh()->returned_at)->not->toBeNull()
                ->and(fn () => app(ReturnRecordFile::class)->handle($loan))->toThrow(BusinessRuleException::class);
        });

        expect(Activity::query()->where('event', 'record_file_lent')->sole()->properties['borrower'])->toBe('Sinta Maharani (fiktif)');
    });

    it('menandai berkas yang lewat tanggal kembali sebagai terlambat', function () {
        $loan = asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(LendRecordFile::class)->handle(recordFile('SIM-000001'), simUnit('POLI-UMUM'), 'Peminjam', today()));

        expect($loan->isOverdue())->toBeFalse();

        $this->travelTo(now()->addDays(2));
        expect($loan->refresh()->isOverdue())->toBeTrue();

        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(ReturnRecordFile::class)->handle($loan));
        expect(Activity::query()->where('event', 'record_file_returned')->sole()->properties['late'])->toBeTrue();
    });

    it('menolak tanggal kembali yang sudah lewat dan peminjam kosong', function () {
        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            expect(fn () => app(LendRecordFile::class)->handle(recordFile('SIM-000001'), simUnit('POLI-UMUM'), 'Peminjam', now()->subDay()))
                ->toThrow(BusinessRuleException::class, 'sebelum hari ini');

            expect(fn () => app(LendRecordFile::class)->handle(recordFile('SIM-000001'), simUnit('POLI-UMUM'), '  ', now()))
                ->toThrow(BusinessRuleException::class, 'Nama peminjam');
        });
    });

    it('hanya petugas rekam medis yang mengelola berkas', function () {
        expect(fn () => asSimRole($this->ws, SimRole::FrontDesk, fn () => app(LendRecordFile::class)->handle(recordFile('SIM-000001'), simUnit('POLI-UMUM'), 'Peminjam', now())))
            ->toThrow(AuthorizationException::class);
    });
});

describe('pelepasan informasi (permintaan salinan)', function () {
    it('menyerahkan salinan hanya setelah permintaan disetujui, dan mencatatnya di log akses', function () {
        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            $record = finalRecord();
            $request = app(RequestRecordRelease::class)->handle($record, 'Asuransi Sehat Sentosa (tiruan)', 'Klaim asuransi');

            expect(fn () => app(ReleaseRecordCopy::class)->handle($request))->toThrow(BusinessRuleException::class, 'disetujui');

            app(DecideReleaseRequest::class)->handle($request, true);
            app(ReleaseRecordCopy::class)->handle($request);

            expect($request->refresh()->status)->toBe(ReleaseRequestStatus::Released)
                ->and($request->released_at)->not->toBeNull()
                ->and(SimRecordAccessLog::query()->where('sim_medical_record_id', $record->id)->sole()->action)->toBe(RecordAccessAction::Print)
                ->and(fn () => app(DecideReleaseRequest::class)->handle($request, false, 'terlambat'))->toThrow(BusinessRuleException::class, 'sudah diputuskan');
        });
    });

    it('mewajibkan alasan saat menolak permintaan', function () {
        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            $request = app(RequestRecordRelease::class)->handle(finalRecord(), 'Keluarga pasien (fiktif)', 'Arsip pribadi');

            expect(fn () => app(DecideReleaseRequest::class)->handle($request, false))->toThrow(BusinessRuleException::class, 'alasan');

            app(DecideReleaseRequest::class)->handle($request, false, 'Belum ada surat kuasa dari pasien');
            expect($request->refresh()->status)->toBe(ReleaseRequestStatus::Rejected);
        });
    });

    it('menolak permintaan salinan untuk RME yang belum final', function () {
        asSimRole($this->ws, SimRole::MedicalRecords, function () {
            $draft = SimMedicalRecord::query()->where('status', MedicalRecordStatus::Draft)->firstOrFail();

            expect(fn () => app(RequestRecordRelease::class)->handle($draft, 'Pemohon', 'Keperluan'))
                ->toThrow(BusinessRuleException::class, 'sudah final');
        });
    });
});
