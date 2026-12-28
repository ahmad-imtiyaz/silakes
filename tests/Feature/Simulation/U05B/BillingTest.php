<?php

use App\Actions\Simulation\Ancillary\CompleteAncillaryOrder;
use App\Actions\Simulation\Ancillary\OrderAncillary;
use App\Actions\Simulation\Ancillary\StartAncillaryOrder;
use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\Billing\RecordPayment;
use App\Actions\Simulation\Inpatient\AdmitPatient;
use App\Actions\Simulation\Inpatient\DischargePatient;
use App\Actions\Simulation\Registration\AddVisitService;
use App\Actions\Simulation\Registration\FinishVisit;
use App\Enums\BillStatus;
use App\Enums\DischargeStatus;
use App\Enums\PaymentMethod;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimTariff;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Billing\CashReport;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\VisitServiceRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

/**
 * Kunjungan rawat jalan selesai dengan layanan REG + KONS-UMUM + LAB-DL (Rp190.000).
 */
function finishedOutpatient(SimWorkspace $ws, string $rm = 'SIM-000006', string $payer = 'UMUM'): SimVisit
{
    $visit = registerAndStart($ws, $rm, 'POLI-UMUM', $payer);

    $order = asSimRole($ws, SimRole::CareProvider, function () use ($visit) {
        app(AddVisitService::class)->handle($visit, simServiceType('KONS-UMUM'));

        return app(OrderAncillary::class)->handle($visit, simUnit('LAB'), simServiceType('LAB-DL'));
    });

    asSimRole($ws, SimRole::Ancillary, function () use ($order) {
        app(StartAncillaryOrder::class)->handle($order);
        app(CompleteAncillaryOrder::class)->handle($order);
    });

    asSimRole($ws, SimRole::CareProvider, fn () => app(FinishVisit::class)->handle($visit->refresh()));

    return $visit->refresh();
}

function cashier(SimWorkspace $ws, Closure $callback): mixed
{
    return asSimRole($ws, SimRole::Cashier, $callback);
}

function billFor(SimWorkspace $ws, SimVisit $visit): SimBill
{
    return cashier($ws, fn () => app(FinalizeBill::class)->handle(app(GenerateBill::class)->handle($visit)));
}

describe('membuat tagihan dari layanan selesai (U-01 → U-05B)', function () {
    it('menjumlahkan layanan × tarif yang berlaku saat layanan diberikan', function () {
        $visit = finishedOutpatient($this->ws);
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['example_outpatient_bill']['total'];

        $bill = cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit));

        inWorkspace($this->ws, function () use ($bill, $expected) {
            expect($bill->status)->toBe(BillStatus::Open)
                ->and($bill->bill_number)->toStartWith('TG-202702-')
                ->and((float) $bill->total_amount)->toBe((float) $expected) // Rp190.000
                ->and($bill->items()->count())->toBe(3)
                ->and($bill->items()->pluck('description')->all())->toContain('Konsultasi dokter umum');
        });

        expect(Activity::query()->where('event', 'bill_generated')->exists())->toBeTrue();
    });

    it('memakai harga beku: tarif yang naik setelah layanan tidak mengubah tagihan', function () {
        $visit = finishedOutpatient($this->ws);

        inWorkspace($this->ws, fn () => SimTariff::query()->whereRelation('serviceType', 'code', 'LAB-DL')->update(['amount' => 999000]));

        $bill = cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit));

        expect((float) $bill->total_amount)->toBe(190000.0);
    });

    it('menagih rawat inap dalam satu tagihan: Rp650.000', function () {
        $visit = registerAndStart($this->ws, 'SIM-000007', 'IGD', 'JKN');
        asSimRole($this->ws, SimRole::CareProvider, fn () => app(AddVisitService::class)->handle($visit, simServiceType('IGD-TRIASE')));
        $admission = asSimRole($this->ws, SimRole::Admission, fn () => app(AdmitPatient::class)->fromVisit($visit, SimBed::query()->where('code', 'MLT-01')->firstOrFail()));
        $this->travelTo(now()->addDays(3));
        asSimRole($this->ws, SimRole::Admission, fn () => app(DischargePatient::class)->handle($admission, DischargeStatus::Recovered));

        $bill = cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit->refresh()));

        expect((float) $bill->total_amount)->toBe((float) RsuSehatBersamaDataset::expectedResults()['U-05B']['example_inpatient_bill']['total']);
    });

    it('menolak tagihan untuk kunjungan yang belum selesai', function () {
        $visit = registerAndStart($this->ws, 'SIM-000006');

        expect(fn () => cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit)))
            ->toThrow(BusinessRuleException::class, 'setelah kunjungan selesai');
    });

    it('membuat satu tagihan per kunjungan dan hanya menambah layanan yang belum ditagih', function () {
        $visit = finishedOutpatient($this->ws);
        $bill = cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit));

        expect(fn () => cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit)))
            ->toThrow(BusinessRuleException::class, 'Semua layanan sudah masuk tagihan');

        // Layanan susulan (mis. tercatat terlambat) masuk ke tagihan yang sama selama masih terbuka.
        inWorkspace($this->ws, fn () => app(VisitServiceRecorder::class)->record($visit, simServiceType('FARM-RESEP'), 1));

        expect(fn () => cashier($this->ws, fn () => app(FinalizeBill::class)->handle($bill)))
            ->toThrow(BusinessRuleException::class, 'Perbarui rincian');

        $same = cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit));

        inWorkspace($this->ws, function () use ($bill, $same) {
            expect($same->id)->toBe($bill->id)
                ->and((float) $same->total_amount)->toBe(205000.0)
                ->and(SimBill::query()->where('sim_visit_id', $same->sim_visit_id)->count())->toBe(1);
        });
    });

    it('mengunci tagihan final dari penambahan rincian', function () {
        $visit = finishedOutpatient($this->ws);
        billFor($this->ws, $visit);

        inWorkspace($this->ws, fn () => app(VisitServiceRecorder::class)->record($visit, simServiceType('FARM-RESEP'), 1));

        expect(fn () => cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit)))
            ->toThrow(BusinessRuleException::class, 'sudah final');
    });

    it('menyediakan tagihan untuk kunjungan riwayat paket data sesuai hasil yang diharapkan', function () {
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['history_bills'];

        foreach ($expected as $rm => $total) {
            $visit = inWorkspace($this->ws, fn () => simPatient($rm)->visits()->sole());
            $bill = cashier($this->ws, fn () => app(GenerateBill::class)->handle($visit));

            expect((float) $bill->total_amount)->toBe((float) $total, "Tagihan {$rm}");
        }
    });
});

describe('kasir menerima pembayaran', function () {
    it('menerima pembayaran sebagian lalu pelunasan dengan kuitansi bernomor', function () {
        $bill = billFor($this->ws, finishedOutpatient($this->ws));

        $first = cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 100000));
        expect($bill->refresh()->status)->toBe(BillStatus::PartiallyPaid)
            ->and($bill->balance())->toBe(90000.0)
            // KW-202702-0001 & -0002 dipakai kuitansi riwayat SIM-000014 (jebakan pembayaran ganda).
            ->and($first->receipt_number)->toBe('KW-202702-0003');

        $second = cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::NonCash, 90000));
        expect($bill->refresh()->status)->toBe(BillStatus::Paid)
            ->and($bill->balance())->toBe(0.0)
            ->and($second->receipt_number)->toBe('KW-202702-0004')
            ->and($second->received_by)->toBe(auth()->id());

        // Tagihan cocok dengan transaksi: total = jumlah layanan = jumlah pembayaran.
        inWorkspace($this->ws, fn () => expect((float) SimPayment::query()->where('sim_bill_id', $bill->id)->sum('amount'))->toBe((float) $bill->total_amount));
    });

    it('menolak pembayaran sebelum tagihan difinalisasi', function () {
        $bill = cashier($this->ws, fn () => app(GenerateBill::class)->handle(finishedOutpatient($this->ws)));

        expect(fn () => cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 10000)))
            ->toThrow(BusinessRuleException::class, 'Finalisasi tagihan dulu');
    });

    it('menolak pembayaran melebihi sisa tagihan', function () {
        $bill = billFor($this->ws, finishedOutpatient($this->ws));

        expect(fn () => cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 200000)))
            ->toThrow(BusinessRuleException::class, 'melebihi sisa tagihan');
    });

    it('hanya membolehkan "dijamin penjamin" untuk pasien dengan penjamin', function () {
        $umum = billFor($this->ws, finishedOutpatient($this->ws, 'SIM-000006', 'UMUM'));

        expect(fn () => cashier($this->ws, fn () => app(RecordPayment::class)->handle($umum, PaymentMethod::Guarantor, 190000)))
            ->toThrow(BusinessRuleException::class, 'Pasien umum membayar sendiri');

        $jkn = billFor($this->ws, finishedOutpatient($this->ws, 'SIM-000008', 'JKN'));
        cashier($this->ws, fn () => app(RecordPayment::class)->handle($jkn, PaymentMethod::Guarantor, 190000));

        expect($jkn->refresh()->status)->toBe(BillStatus::Paid);
    });

    it('menolak peran selain kasir mengelola tagihan dan menerima pembayaran', function () {
        $visit = finishedOutpatient($this->ws);

        expect(fn () => asSimRole($this->ws, SimRole::FrontDesk, fn () => app(GenerateBill::class)->handle($visit)))
            ->toThrow(AuthorizationException::class);

        $bill = billFor($this->ws, $visit);

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 1000)))
            ->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 1000)))
            ->toThrow(AuthorizationException::class);
    });
});

describe('koreksi pembayaran berotorisasi', function () {
    it('mencatat koreksi sebagai baris negatif dengan alasan dan persetujuan Pimpinan', function () {
        $bill = billFor($this->ws, finishedOutpatient($this->ws));
        $payment = cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 190000));

        $correction = asSimRole($this->ws, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($payment, 'Salah pilih pasien saat input'));

        expect((float) $correction->amount)->toBe(-190000.0)
            ->and($correction->corrects_payment_id)->toBe($payment->id)
            ->and($correction->approved_by)->toBe(auth()->id())
            ->and($bill->refresh()->status)->toBe(BillStatus::Final)
            ->and($bill->balance())->toBe(190000.0)
            ->and((float) $payment->refresh()->amount)->toBe(190000.0); // pembayaran lama tidak diubah

        expect(Activity::query()->where('event', 'payment_corrected')->sole()->properties['reason'])->toBe('Salah pilih pasien saat input');
    });

    it('mewajibkan alasan, peran Pimpinan, dan tidak bisa dikoreksi dua kali', function () {
        $bill = billFor($this->ws, finishedOutpatient($this->ws));
        $payment = cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 100000));

        expect(fn () => cashier($this->ws, fn () => app(CorrectPayment::class)->handle($payment, 'Salah input')))
            ->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($payment, '')))
            ->toThrow(BusinessRuleException::class, 'alasan koreksi');

        $correction = asSimRole($this->ws, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($payment, 'Nominal salah ketik'));
        expect($bill->refresh()->status)->toBe(BillStatus::Final);

        expect(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($payment, 'Koreksi ulang')))
            ->toThrow(BusinessRuleException::class, 'sudah pernah dikoreksi')
            ->and(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($correction, 'Koreksi atas koreksi')))
            ->toThrow(BusinessRuleException::class, 'tidak bisa dikoreksi lagi');
    });
});

it('menyusun rekap kas harian per cara bayar termasuk koreksi', function () {
    $bill = billFor($this->ws, finishedOutpatient($this->ws));
    $cash = cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 100000));
    cashier($this->ws, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::NonCash, 90000));
    asSimRole($this->ws, SimRole::Executive, fn () => app(CorrectPayment::class)->handle($cash, 'Uji koreksi kas'));

    $report = inWorkspace($this->ws, fn () => app(CashReport::class)->for(now()));

    expect($report['methods']['cash']['total'])->toBe(0.0)
        ->and($report['methods']['cash']['count'])->toBe(1)
        ->and($report['methods']['non_cash']['total'])->toBe(90000.0)
        ->and($report['gross'])->toBe(190000.0)
        ->and($report['corrections'])->toBe(-100000.0)
        ->and($report['net'])->toBe(90000.0);

    // Ruang kelompok lain tidak ikut terhitung.
    $other = seededWorkspace('B');
    expect(inWorkspace($other, fn () => app(CashReport::class)->for(now()))['payments'])->toBeEmpty();
});
