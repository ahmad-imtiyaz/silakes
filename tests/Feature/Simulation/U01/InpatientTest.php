<?php

use App\Actions\Simulation\Inpatient\AdmitPatient;
use App\Actions\Simulation\Inpatient\DischargePatient;
use App\Actions\Simulation\Inpatient\MarkBedReady;
use App\Actions\Simulation\Inpatient\TransferBed;
use App\Actions\Simulation\Registration\AddVisitService;
use App\Actions\Simulation\Registration\FinishVisit;
use App\Enums\AdmissionEntrySource;
use App\Enums\BedStatus;
use App\Enums\DischargeStatus;
use App\Enums\SimRole;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->ws = seededWorkspace();
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(20, 0));
});

function bed(string $code): SimBed
{
    return SimBed::query()->where('code', $code)->firstOrFail();
}

/**
 * Setiap tempat tidur berstatus "terisi" bila dan hanya bila ada hunian aktif.
 */
function assertBedBoardMatchesOccupancies(SimWorkspace $ws): void
{
    inWorkspace($ws, function () {
        foreach (SimBed::query()->with('activeOccupancy')->get() as $bed) {
            expect($bed->status === BedStatus::Occupied)->toBe($bed->activeOccupancy !== null, "Status {$bed->code} tidak cocok dengan huniannya");
        }
    });
}

it('menjalankan skenario bukti praktik: pasien lama → rawat inap → pindah tempat tidur → pulang', function () {
    // Pasien lama datang ke IGD (No. RM lama, kunjungan baru).
    $visit = registerAndStart($this->ws, 'SIM-000007', 'IGD');
    asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddVisitService::class)->handle($visit, simServiceType('IGD-TRIASE')));

    $admission = asSimRole($this->ws, SimRole::Admission, fn () => app(AdmitPatient::class)->fromVisit($visit, bed('MLT-01')));

    $this->travelTo(now()->addDay());
    asSimRole($this->ws, SimRole::Admission, fn () => app(TransferBed::class)->handle($admission, bed('MLT-02'), 'Dekat ruang perawat (simulasi)'));

    $this->travelTo(now()->addDays(2)->setTime(10, 0));
    asSimRole($this->ws, SimRole::Admission, fn () => app(DischargePatient::class)->handle($admission, DischargeStatus::Recovered));

    $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['example_inpatient_bill'];

    inWorkspace($this->ws, function () use ($visit, $admission, $expected) {
        $visit->refresh();

        expect($visit->patient->rm_number)->toBe('SIM-000007')
            ->and($visit->visit_type)->toBe(VisitType::Inpatient)
            ->and($visit->status)->toBe(VisitStatus::Done)
            ->and($admission->refresh()->entry_source)->toBe(AdmissionEntrySource::FromVisit)
            ->and($admission->occupancies()->count())->toBe(2)
            ->and((float) $visit->services()->sum('amount'))->toBe((float) $expected['total']); // satu tagihan: Rp650.000

        $room = $visit->services()->whereRelation('serviceType', 'code', 'KMR')->sole();
        expect((float) $room->qty)->toBe(3.0)->and((float) $room->unit_price)->toBe(150000.0);

        expect(bed('MLT-01')->status)->toBe(BedStatus::Cleaning)
            ->and(bed('MLT-02')->status)->toBe(BedStatus::Cleaning);
    });

    expect(Activity::query()->where('event', 'bed_transferred')->sole()->properties['reason'])->toBe('Dekat ruang perawat (simulasi)');
    assertBedBoardMatchesOccupancies($this->ws);
});

it('tidak mengizinkan satu tempat tidur dipakai dua episode aktif (uji penerimaan U-01)', function () {
    $first = registerAndStart($this->ws, 'SIM-000001', 'IGD');
    $second = registerAndStart($this->ws, 'SIM-000002', 'IGD');

    asSimRole($this->ws, SimRole::Admission, function () use ($first, $second) {
        app(AdmitPatient::class)->fromVisit($first, bed('MLT-01'));

        expect(fn () => app(AdmitPatient::class)->fromVisit($second, bed('MLT-01')))
            ->toThrow(BusinessRuleException::class, 'sedang ditempati pasien lain');
    });

    // Walau status tempat tidur dibuat salah (mis. diubah manual), database tetap menolak.
    inWorkspace($this->ws, fn () => bed('MLT-01')->update(['status' => BedStatus::Available]));

    asSimRole($this->ws, SimRole::Admission, function () use ($second) {
        expect(fn () => app(AdmitPatient::class)->fromVisit($second, bed('MLT-01')))->toThrow(BusinessRuleException::class, 'sedang ditempati pasien lain');
    });

    inWorkspace($this->ws, fn () => expect(SimBedOccupancy::query()->whereNull('to_at')->count())->toBe(1));
});

it('menghitung biaya kamar per kelas saat pindah kelas', function () {
    $visit = registerAndStart($this->ws, 'SIM-000004', 'IGD', 'ASR');
    $admission = asSimRole($this->ws, SimRole::Admission, fn () => app(AdmitPatient::class)->fromVisit($visit, bed('MLT-03')));

    $this->travelTo(now()->addDay());
    asSimRole($this->ws, SimRole::Admission, fn () => app(TransferBed::class)->handle($admission, bed('MWR-03'), 'Permintaan naik kelas'));

    $this->travelTo(now()->addDays(2));
    asSimRole($this->ws, SimRole::Admission, fn () => app(DischargePatient::class)->handle($admission, DischargeStatus::Recovered));

    inWorkspace($this->ws, function () use ($visit) {
        $rooms = $visit->services()->whereRelation('serviceType', 'code', 'KMR')->get()->mapWithKeys(fn ($s) => [(int) $s->unit_price => (float) $s->qty]);

        expect($rooms->all())->toBe([150000 => 1.0, 750000 => 2.0]);
    });
});

it('menghitung minimal satu hari untuk rawat inap di hari yang sama', function () {
    $visit = registerAndStart($this->ws, 'SIM-000005', 'IGD');
    $admission = asSimRole($this->ws, SimRole::Admission, fn () => app(AdmitPatient::class)->fromVisit($visit, bed('MLT-04')));

    $this->travelTo(now()->addHours(2));
    asSimRole($this->ws, SimRole::Admission, fn () => app(DischargePatient::class)->handle($admission, DischargeStatus::OwnRequest));

    inWorkspace($this->ws, fn () => expect((float) $visit->services()->whereRelation('serviceType', 'code', 'KMR')->sole()->qty)->toBe(1.0));
});

it('membuat kunjungan untuk admisi langsung', function () {
    $admission = asSimRole($this->ws, SimRole::Admission, fn () => app(AdmitPatient::class)->direct(simPatient('SIM-000010'), simPayer('JKN'), bed('MWR-01')));

    inWorkspace($this->ws, function () use ($admission) {
        $visit = $admission->visit;

        expect($admission->entry_source)->toBe(AdmissionEntrySource::Direct)
            ->and($visit->visit_type)->toBe(VisitType::Inpatient)
            ->and($visit->serviceUnit->code)->toBe('ADM')
            ->and($visit->services()->with('serviceType')->get()->pluck('serviceType.code')->all())->toBe(['REG', 'ADM-RI']);
    });
});

it('menolak admisi ganda untuk pasien yang masih dirawat', function () {
    $visit = registerAndStart($this->ws, 'SIM-000001', 'IGD');

    asSimRole($this->ws, SimRole::Admission, function () use ($visit) {
        app(AdmitPatient::class)->fromVisit($visit, bed('MLT-01'));

        expect(fn () => app(AdmitPatient::class)->direct(simPatient('SIM-000001'), simPayer('UMUM'), bed('MLT-02')))
            ->toThrow(BusinessRuleException::class, 'masih dirawat inap');
    });
});

it('mewajibkan pulang lewat menu rawat inap dan menandai tempat tidur siap setelah dibersihkan', function () {
    $visit = registerAndStart($this->ws, 'SIM-000001', 'IGD');
    $admission = asSimRole($this->ws, SimRole::Admission, fn () => app(AdmitPatient::class)->fromVisit($visit, bed('MLT-01')));

    asSimRole($this->ws, SimRole::CareProvider, function () use ($visit) {
        expect(fn () => app(FinishVisit::class)->handle($visit->refresh()))->toThrow(BusinessRuleException::class, 'pulang rawat inap');
    });

    asSimRole($this->ws, SimRole::Admission, function () use ($admission) {
        app(DischargePatient::class)->handle($admission, DischargeStatus::Recovered);
        app(MarkBedReady::class)->handle(bed('MLT-01'));

        expect(bed('MLT-01')->status)->toBe(BedStatus::Available);
    });

    assertBedBoardMatchesOccupancies($this->ws);
});

it('membatasi admisi ke petugas admisi', function () {
    $visit = registerAndStart($this->ws, 'SIM-000001', 'IGD');

    asSimRole($this->ws, SimRole::FrontDesk, function () use ($visit) {
        expect(fn () => app(AdmitPatient::class)->fromVisit($visit, bed('MLT-01')))->toThrow(AuthorizationException::class);
    });
});
