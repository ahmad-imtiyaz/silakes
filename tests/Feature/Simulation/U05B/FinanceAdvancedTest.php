<?php

use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\DecideBillAdjustment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\Billing\RecordPayment;
use App\Actions\Simulation\Billing\RequestBillAdjustment;
use App\Actions\Simulation\Billing\SetTariff;
use App\Actions\Simulation\Finance\FinalizeCostSheet;
use App\Actions\Simulation\Finance\FinalizeReconciliation;
use App\Actions\Simulation\Finance\SaveCostSheet;
use App\Actions\Simulation\Logistics\RecordStockUsage;
use App\Enums\BillAdjustmentStatus;
use App\Enums\BillStatus;
use App\Enums\CostSheetStatus;
use App\Enums\CostVolumeSource;
use App\Enums\PaymentMethod;
use App\Enums\ServiceCategory;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimReconciliation;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Billing\BillComponentGroup;
use App\Simulation\Billing\BillComponents;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Datasets\RsuFinanceData;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Finance\CashFlowSummary;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\Finance\CostSheetResult;
use App\Simulation\Finance\CostSheetSources;
use App\Simulation\Finance\ReceivablesReport;
use App\Simulation\Finance\ReconciliationChecker;
use App\Simulation\Finance\ReconciliationResult;
use App\Simulation\SimGate;
use App\Simulation\SimWorkspaceSeeder;
use App\Simulation\WorkspaceData;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05B lanjutan (langkah 16-4): komponen & koreksi rincian tagihan (KTG-), piutang, lembar biaya
 * layanan (LBY-), rekonsiliasi R-1–R-6 + berita rekonsiliasi (REK-), jebakan duplicate_payment.
 * Rancangan: docs/erd/12-u05b-keuangan-lanjutan.md.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

/** Tagihan final kunjungan riwayat pasien (dibuat & difinalisasi kasir). */
function faFinalBill(SimWorkspace $ws, string $rm): SimBill
{
    return asSimRole($ws, SimRole::Cashier, function () use ($rm) {
        $visit = simPatient($rm)->visits()->sole();
        $bill = app(GenerateBill::class)->handle($visit);

        return app(FinalizeBill::class)->handle($bill)->refresh();
    });
}

function faDuplicateBill(SimWorkspace $ws): SimBill
{
    return inWorkspace($ws, fn () => SimBill::query()->whereHas('visit.patient', fn ($q) => $q->where('rm_number', 'SIM-000014'))->sole());
}

function faReconcile(SimWorkspace $ws, string $start = '2027-02-01', string $end = '2027-02-15'): ReconciliationResult
{
    return inWorkspace($ws, fn () => app(ReconciliationChecker::class)->check(CarbonImmutable::parse($start), CarbonImmutable::parse($end)));
}

/** @param array<string, mixed> $data */
function faAdjust(SimWorkspace $ws, SimBill $bill, array $data): SimBillAdjustment
{
    return asSimRole($ws, SimRole::Cashier, fn () => app(RequestBillAdjustment::class)->handle($bill, $data + [
        'description' => 'Koreksi rincian',
        'reason' => 'Salah input jumlah layanan',
    ]));
}

/**
 * Isian lembar biaya dari kasus latihan paket data (LAB-DL, PB-05, Januari 2027).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function faCostInput(array $overrides = []): array
{
    $case = RsuFinanceData::payload()['cost_case'];
    $account = fn (string $code) => SimAccount::query()->where('code', $code)->value('id');
    $lines = [];

    foreach ($case['direct'] as $line) {
        $lines[] = ['kind' => 'direct', 'sim_account_id' => $account($line['account']), 'description' => $line['description'], 'amount' => $line['amount']];
    }

    foreach ($case['shared'] as $line) {
        $lines[] = ['kind' => 'shared', 'sim_account_id' => $account($line['account']), 'description' => $line['description'], 'amount' => $line['amount'],
            'allocation_base' => $line['allocation_base'], 'base_value' => $line['base_value'], 'base_total' => $line['base_total']];
    }

    return $overrides + [
        'sim_cost_center_id' => SimCostCenter::query()->where('code', $case['cost_center'])->value('id'),
        'sim_service_type_id' => simServiceType($case['service'])->id,
        'period' => '2027-01',
        'volume_source' => 'manual',
        'volume' => $case['volume'],
        'volume_note' => $case['volume_note'],
        'lines' => $lines,
    ];
}

/** @param array<string, mixed> $overrides */
function faSaveSheet(SimWorkspace $ws, array $overrides = [], ?SimCostSheet $sheet = null): SimCostSheet
{
    return asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle(faCostInput($overrides), $sheet));
}

function faResult(SimWorkspace $ws, SimCostSheet $sheet): CostSheetResult
{
    return inWorkspace($ws, fn () => app(CostSheetCalculator::class)->calculate($sheet->refresh()->load(['lines', 'serviceType'])));
}

describe('paket data: jebakan pembayaran ganda SIM-000014', function () {
    it('menyiapkan tagihan final Rp100.000 yang dibayar tunai dua kali dalam 2 menit', function () {
        $bill = faDuplicateBill($this->ws);
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['duplicate_payment'];

        inWorkspace($this->ws, function () use ($bill, $expected) {
            $payments = $bill->payments()->orderBy('paid_at')->get();

            expect((float) $bill->total_amount)->toBe((float) $expected['total'])
                ->and((float) $bill->paid_amount)->toBe((float) $expected['paid_before'])
                ->and($bill->status)->toBe(BillStatus::Paid)
                ->and($bill->isOverpaid())->toBeTrue()
                ->and($bill->items()->count())->toBe(2)
                ->and($payments)->toHaveCount(2)
                ->and($payments->every(fn (SimPayment $p) => $p->method === PaymentMethod::Cash && (float) $p->amount === 100000.0))->toBeTrue()
                ->and((int) $payments[0]->paid_at->diffInMinutes($payments[1]->paid_at))->toBe(2)
                ->and($bill->visit->medicalRecord->status->value)->toBe('final');
        });

        expect(collect(RsuSehatBersamaDataset::traps())->firstWhere('key', 'duplicate_payment'))
            ->toMatchArray(['unit' => 'U-05B', 'rm_number' => 'SIM-000014']);
    });

    it('menemukan pembayaran ganda dan kelebihan bayar, lalu hilang setelah koreksi disetujui', function () {
        $bill = faDuplicateBill($this->ws);
        $result = faReconcile($this->ws);

        expect($result->findingsFor('R-1'))->toHaveCount(1)
            ->and($result->findingsFor('R-1')[0]->refs)->toContain($bill->bill_number)
            ->and($result->findingsFor('R-4'))->toHaveCount(1)
            ->and($result->findingsFor('R-4')[0]->amount)->toBe(100000.0)
            ->and($result->summary['overpaid'])->toBe(100000.0);

        $second = inWorkspace($this->ws, fn () => $bill->payments()->orderByDesc('paid_at')->first());
        asSimRole($this->ws, SimRole::Approver, fn () => app(CorrectPayment::class)->handle($second, 'Pembayaran ganda: kuitansi kedua tercatat dua kali'));

        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['duplicate_payment'];
        $bill->refresh();
        expect((float) $bill->paid_amount)->toBe((float) $expected['paid_after'])
            ->and($bill->balance())->toBe((float) $expected['balance_after'])
            ->and($bill->status)->toBe(BillStatus::Paid);

        $after = faReconcile($this->ws);
        expect($after->findingsFor('R-1'))->toBe([])
            ->and($after->findingsFor('R-4'))->toBe([])
            ->and($after->findingsFor('R-5'))->toBe([])
            ->and($after->findingsFor('R-6'))->toBe([]);

        $balance = collect($after->balances)->firstWhere('rmNumber', 'SIM-000014');
        expect($balance->total)->toBe(100000.0)->and($balance->paid)->toBe(100000.0)->and($balance->balance())->toBe(0.0);
    });
});

describe('koreksi pembayaran (perbaikan status)', function () {
    it('mengembalikan status sesuai sisa: koreksi satu-satunya pembayaran membuat tagihan kembali final', function () {
        $bill = faFinalBill($this->ws, 'SIM-000002');
        $payment = asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 190000));
        expect($bill->refresh()->status)->toBe(BillStatus::Paid);

        asSimRole($this->ws, SimRole::Approver, fn () => app(CorrectPayment::class)->handle($payment, 'Salah pilih tagihan pasien'));
        expect($bill->refresh()->status)->toBe(BillStatus::Final)->and($bill->balance())->toBe(190000.0);
    });

    it('menghitung status lunas, sebagian, atau final dari jumlah dibayar dan total', function () {
        expect(SimBill::settledStatus(100000, 100000))->toBe(BillStatus::Paid)
            ->and(SimBill::settledStatus(200000, 100000))->toBe(BillStatus::Paid)
            ->and(SimBill::settledStatus(50000, 100000))->toBe(BillStatus::PartiallyPaid)
            ->and(SimBill::settledStatus(0, 100000))->toBe(BillStatus::Final);
    });
});

describe('komponen dan koreksi rincian tagihan', function () {
    it('mengelompokkan rincian per jenis layanan dengan subtotal yang sama dengan total', function () {
        $bill = faFinalBill($this->ws, 'SIM-000003');

        $groups = inWorkspace($this->ws, fn () => BillComponents::group($bill));
        $map = collect($groups)->mapWithKeys(fn (BillComponentGroup $g) => [$g->category?->value => $g->subtotal()])->all();

        expect($map)->toBe([
            ServiceCategory::Registration->value => 25000.0,
            ServiceCategory::Room->value => 450000.0,
            ServiceCategory::Procedure->value => 125000.0,
            ServiceCategory::Administration->value => 50000.0,
        ])->and(array_sum($map))->toBe((float) $bill->total_amount)
            ->and($groups[0]->label())->toBe('Pendaftaran');
    });

    it('koreksi pengurangan menunggu persetujuan, lalu mengubah total dan bisa dilunasi', function () {
        $bill = faFinalBill($this->ws, 'SIM-000002');
        $lab = inWorkspace($this->ws, fn () => $bill->items()->where('description', 'Pemeriksaan darah lengkap')->sole());

        $adjustment = faAdjust($this->ws, $bill, ['sim_bill_item_id' => $lab->id, 'amount' => -90000, 'description' => 'Pemeriksaan darah tidak jadi dilakukan']);
        expect($adjustment->adjustment_number)->toBe('KTG-0001')
            ->and($adjustment->status)->toBe(BillAdjustmentStatus::Requested)
            ->and((float) $bill->refresh()->total_amount)->toBe(190000.0);

        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBillAdjustment::class)->approve($adjustment, 'Sesuai catatan unit'));

        $bill->refresh();
        expect((float) $bill->total_amount)->toBe(100000.0)
            ->and($bill->status)->toBe(BillStatus::Final)
            ->and((float) inWorkspace($this->ws, fn () => $bill->items()->sum('amount')))->toBe(190000.0); // rincian lama utuh

        asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 100000));
        expect($bill->refresh()->status)->toBe(BillStatus::Paid)->and($bill->balance())->toBe(0.0);

        $log = Activity::query()->where('event', 'bill_adjustment_approved')->sole();
        expect($log->properties['total_before'])->toEqual(190000)
            ->and($log->properties['total_after'])->toEqual(100000);
    });

    it('koreksi pada tagihan lunas bisa menghasilkan kelebihan bayar atau sisa tagihan', function () {
        $bill = faFinalBill($this->ws, 'SIM-000002');
        asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 190000));

        $minus = faAdjust($this->ws, $bill, ['amount' => -40000]);
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBillAdjustment::class)->approve($minus));
        expect($bill->refresh()->isOverpaid())->toBeTrue()->and($bill->status)->toBe(BillStatus::Paid);
        expect(faReconcile($this->ws)->findingsFor('R-4'))->toHaveCount(2); // + SIM-000014

        $plus = faAdjust($this->ws, $bill, ['amount' => 60000, 'description' => 'Tambahan layanan yang terlewat']);
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBillAdjustment::class)->approve($plus));
        expect((float) $bill->refresh()->total_amount)->toBe(210000.0)
            ->and($bill->status)->toBe(BillStatus::PartiallyPaid)
            ->and($bill->balance())->toBe(20000.0);
    });

    it('menolak koreksi yang tidak sah', function () {
        $open = asSimRole($this->ws, SimRole::Cashier, fn () => app(GenerateBill::class)->handle(simPatient('SIM-000001')->visits()->sole()));
        expect(fn () => faAdjust($this->ws, $open, ['amount' => -10000]))->toThrow(BusinessRuleException::class, 'masih terbuka');

        $bill = faFinalBill($this->ws, 'SIM-000002');
        $lab = inWorkspace($this->ws, fn () => $bill->items()->where('description', 'Pemeriksaan darah lengkap')->sole());

        expect(fn () => faAdjust($this->ws, $bill, ['amount' => 0]))->toThrow(BusinessRuleException::class, 'Nilai koreksi')
            ->and(fn () => faAdjust($this->ws, $bill, ['amount' => -1000, 'reason' => 'x']))->toThrow(BusinessRuleException::class, 'alasan')
            ->and(fn () => faAdjust($this->ws, $bill, ['amount' => -1000, 'description' => ' ']))->toThrow(BusinessRuleException::class, 'uraian')
            ->and(fn () => faAdjust($this->ws, $bill, ['amount' => -200000]))->toThrow(BusinessRuleException::class, 'negatif')
            ->and(fn () => faAdjust($this->ws, $bill, ['sim_bill_item_id' => $lab->id, 'amount' => -95000]))->toThrow(BusinessRuleException::class, 'melebihi nilai rincian');

        $other = faFinalBill($this->ws, 'SIM-000004');
        $foreign = inWorkspace($this->ws, fn () => $other->items()->first());
        expect(fn () => faAdjust($this->ws, $bill, ['sim_bill_item_id' => $foreign->id, 'amount' => -1000]))->toThrow(BusinessRuleException::class, 'bukan bagian');

        $adjustment = faAdjust($this->ws, $bill, ['amount' => -10000]);
        expect(fn () => asSimRole($this->ws, SimRole::Cashier, fn () => app(DecideBillAdjustment::class)->approve($adjustment)))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(RequestBillAdjustment::class)->handle($bill, ['description' => 'a', 'amount' => 1, 'reason' => 'alasan panjang'])))->toThrow(AuthorizationException::class);

        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBillAdjustment::class)->reject($adjustment, 'Tidak ada bukti dari unit'));
        expect($adjustment->refresh()->status)->toBe(BillAdjustmentStatus::Rejected)
            ->and((float) $bill->refresh()->total_amount)->toBe(190000.0)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBillAdjustment::class)->approve($adjustment)))->toThrow(BusinessRuleException::class, 'sudah Ditolak');
    });
});

describe('piutang', function () {
    it('mencatat piutang pasien dan penjamin dengan umur dari tanggal tagihan final', function () {
        faFinalBill($this->ws, 'SIM-000002'); // Umum, belum dibayar
        $jkn = faFinalBill($this->ws, 'SIM-000001');
        asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($jkn, PaymentMethod::Guarantor, 100000));

        $rows = inWorkspace($this->ws, fn () => app(ReceivablesReport::class)->rows());
        $byRm = collect($rows)->keyBy(fn ($row) => $row->bill->visit->patient->rm_number);

        // SIM-000014 lunas (lebih bayar) bukan piutang; 7 kunjungan kasus klaim bulan lalu = piutang penjamin yang belum diklaim.
        expect($byRm->keys()->sort()->values()->all())->toBe(['SIM-000001', 'SIM-000002', 'SIM-000006', 'SIM-000007', 'SIM-000008', 'SIM-000010', 'SIM-000012', 'SIM-000017', 'SIM-000019'])
            ->and($byRm['SIM-000002']->patient)->toBe(190000.0)
            ->and($byRm['SIM-000002']->guarantor)->toBe(0.0)
            ->and($byRm['SIM-000001']->patient)->toBe(0.0)
            ->and($byRm['SIM-000001']->guarantor)->toBe(100000.0)
            ->and($byRm['SIM-000002']->bucket())->toBe('0_30');

        $later = inWorkspace($this->ws, fn () => app(ReceivablesReport::class)->rows(now()->addDays(45)));
        $totals = ReceivablesReport::totals($later);
        expect($totals['patient']['31_60'])->toBe(190000.0)
            ->and($totals['guarantor']['31_60'])->toBe(100000.0)
            ->and($totals['patient_total'])->toBe(190000.0);

        expect(ReceivablesReport::bucketFor(30))->toBe('0_30')
            ->and(ReceivablesReport::bucketFor(31))->toBe('31_60')
            ->and(ReceivablesReport::bucketFor(61))->toBe('over_60');
    });
});

describe('lembar biaya layanan', function () {
    it('bukti praktik: (Rp8.000.000 + alokasi Rp2.000.000) ÷ 100 = Rp100.000, selisih tarif −Rp10.000', function () {
        $sheet = faSaveSheet($this->ws);
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['cost_sheet'];

        expect($sheet->sheet_number)->toBe('LBY-0001')
            ->and($sheet->status)->toBe(CostSheetStatus::Draft)
            ->and($sheet->volume_source)->toBe(CostVolumeSource::Manual)
            ->and($sheet->period_start->toDateString())->toBe('2027-01-01')
            ->and($sheet->period_end->toDateString())->toBe('2027-01-31');

        $result = faResult($this->ws, $sheet);
        expect($result->direct)->toBe((float) $expected['direct'])
            ->and($result->allocated)->toBe((float) $expected['allocated'])
            ->and($result->sharedPool)->toBe(10000000.0)
            ->and($result->total())->toBe(10000000.0)
            ->and($result->unitCost())->toBe((float) $expected['unit_cost'])
            ->and($result->tariff)->toBe((float) $expected['tariff'])
            ->and($result->difference())->toBe((float) $expected['difference'])
            ->and($result->differencePercent())->toBe(-11.1);

        expect(CostSheetCalculator::allocate(10000000, 20, 100))->toBe(2000000.0)
            ->and(CostSheetCalculator::allocate(1000, 1, 3))->toBe(333.0);
    });

    it('finalisasi membekukan tarif dan mengunci lembar biaya', function () {
        $sheet = faSaveSheet($this->ws, ['period' => '2027-02']);
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeCostSheet::class)->handle($sheet));

        $sheet->refresh();
        expect($sheet->status)->toBe(CostSheetStatus::Final)->and((float) $sheet->tariff_amount)->toBe(90000.0);

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SetTariff::class)->handle([
            'serviceTypeId' => simServiceType('LAB-DL')->id, 'payerId' => null, 'bedClass' => null,
            'amount' => 110000, 'validFrom' => '2027-02-16', 'reason' => 'Penyesuaian tarif laboratorium',
        ]));

        expect(faResult($this->ws, $sheet)->tariff)->toBe(90000.0)
            ->and(inWorkspace($this->ws, fn () => app(CostSheetCalculator::class)->generalTariff(simServiceType('LAB-DL'), $sheet->period_end)))->toBe(110000.0)
            ->and(fn () => faSaveSheet($this->ws, ['period' => '2027-02'], $sheet))->toThrow(BusinessRuleException::class, 'sudah final')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->delete($sheet)))->toThrow(BusinessRuleException::class, 'sudah final')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeCostSheet::class)->handle($sheet)))->toThrow(BusinessRuleException::class, 'sudah final');

        expect(Activity::query()->where('event', 'cost_sheet_finalized')->sole()->properties['unit_cost'])->toEqual(100000);
    });

    it('menarik volume dari layanan selesai U-01 dan pemakaian barang dari kartu stok U-05C', function () {
        // Riwayat SIM-000002 (kemarin) punya satu pemeriksaan darah lengkap selesai.
        $volume = inWorkspace($this->ws, fn () => app(CostSheetSources::class)->serviceVolume(simServiceType('LAB-DL'), CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28')));
        expect($volume)->toBe(1);

        $before = inWorkspace($this->ws, fn () => app(CostSheetSources::class)->stockUsage(SimCostCenter::query()->where('code', 'PB-04')->sole(), CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28')));

        $usage = asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(RecordStockUsage::class)->handle(
            SimStockLocation::query()->where('code', 'IGD')->sole(), SimItem::query()->where('code', 'BHP-001')->sole(), 2, 'Perawatan luka'));
        $cost = inWorkspace($this->ws, fn () => (float) SimStockMovement::query()->where('reference_number', $usage->usage_number)->where('type', StockMovementType::Usage->value)
            ->get()->sum(fn (SimStockMovement $m) => -$m->quantity * (float) $m->unit_cost));

        $after = inWorkspace($this->ws, fn () => app(CostSheetSources::class)->stockUsage(SimCostCenter::query()->where('code', 'PB-04')->sole(), CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28')));
        expect($cost)->toBeGreaterThan(0.0)
            ->and(round($after->amount - $before->amount, 2))->toBe(round($cost, 2))
            ->and($after->numbers)->toContain($usage->usage_number)
            ->and($after->locations)->toContain('IGD');

        $sheet = faSaveSheet($this->ws, [
            'sim_cost_center_id' => SimCostCenter::query()->where('code', 'PB-04')->value('id'),
            'sim_service_type_id' => simServiceType('IGD-TRIASE')->id,
            'period' => '2027-02',
            'volume_source' => 'services',
            'lines' => [['kind' => 'direct', 'source' => 'stock_usage', 'amount' => 1]],
        ]);

        $line = inWorkspace($this->ws, fn () => $sheet->lines()->sole());
        expect($sheet->volume_source)->toBe(CostVolumeSource::Services)
            ->and($sheet->volume)->toBe(1) // riwayat SIM-000003 masuk lewat IGD
            ->and((float) $line->amount)->toBe($after->amount) // nilai isian diabaikan, dihitung ulang
            ->and($line->source_meta['numbers'])->toContain($usage->usage_number)
            ->and($line->description)->toBe('Pemakaian barang (kartu stok)');
    });

    it('menolak isian lembar biaya yang tidak lengkap atau ganda', function () {
        $shared = ['kind' => 'shared', 'description' => 'Listrik', 'amount' => 1000000];

        expect(fn () => faSaveSheet($this->ws, ['volume_note' => '']))->toThrow(BusinessRuleException::class, 'keterangan sumbernya')
            ->and(fn () => faSaveSheet($this->ws, ['volume' => 2.5]))->toThrow(BusinessRuleException::class, 'bilangan bulat')
            ->and(fn () => faSaveSheet($this->ws, ['period' => '2027-03']))->toThrow(BusinessRuleException::class, 'akan datang')
            ->and(fn () => faSaveSheet($this->ws, ['period' => '2027-13']))->toThrow(BusinessRuleException::class, 'Pilih periode')
            ->and(fn () => faSaveSheet($this->ws, ['lines' => [$shared]]))->toThrow(BusinessRuleException::class, 'dasar alokasi')
            ->and(fn () => faSaveSheet($this->ws, ['lines' => [$shared + ['allocation_base' => 'Luas', 'base_value' => 120, 'base_total' => 100]]]))->toThrow(BusinessRuleException::class, 'tidak boleh melebihi')
            ->and(fn () => faSaveSheet($this->ws, ['lines' => [['kind' => 'direct', 'description' => 'Reagen', 'amount' => 0]]]))->toThrow(BusinessRuleException::class, 'lebih dari nol')
            ->and(fn () => faSaveSheet($this->ws, ['lines' => [['kind' => 'direct', 'description' => 'Reagen', 'amount' => 10, 'sim_account_id' => SimAccount::query()->where('code', '4.1.03')->value('id')]]]))->toThrow(BusinessRuleException::class, 'akun belanja')
            ->and(fn () => faSaveSheet($this->ws, ['lines' => [['kind' => 'direct', 'source' => 'overtime', 'description' => 'Lembur', 'amount' => 10]]]))->toThrow(BusinessRuleException::class, 'Tidak ada lembur yang diteruskan Bagian SDM')
            ->and(fn () => faSaveSheet($this->ws, ['lines' => [['kind' => 'direct', 'source' => 'stock_usage']], 'period' => '2026-06']))->toThrow(BusinessRuleException::class, 'Tidak ada pemakaian');

        $draft = faSaveSheet($this->ws, ['volume' => null, 'volume_note' => null]);
        expect($draft->volume)->toBeNull()
            ->and(fn () => faSaveSheet($this->ws))->toThrow(BusinessRuleException::class, 'sudah ada (LBY-0001)')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeCostSheet::class)->handle($draft)))->toThrow(BusinessRuleException::class, 'volume');

        $updated = faSaveSheet($this->ws, [], $draft);
        expect($updated->id)->toBe($draft->id)->and($updated->volume)->toBe(100);

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->delete($updated));
        expect(inWorkspace($this->ws, fn () => SimCostSheet::query()->count()))->toBe(0);

        expect(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(SaveCostSheet::class)->handle(faCostInput())))->toThrow(AuthorizationException::class);
    });
});

describe('rekonsiliasi dan laporan', function () {
    it('menemukan tagihan kosong, layanan belum ditagih, dan jumlah dibayar yang tidak cocok', function () {
        $result = faReconcile($this->ws);

        // Lima kunjungan riwayat lain selesai bulan ini tetapi belum ditagih.
        expect(collect($result->findingsFor('R-3'))->map(fn ($f) => $f->refs[0])->all())->toHaveCount(5)
            ->and($result->findingsFor('R-2'))->toBe([])
            ->and($result->summary['bills'])->toBe(1)
            ->and($result->summary['billed'])->toBe(100000.0)
            ->and($result->summary['visits_done'])->toBe(6);

        $bill = faFinalBill($this->ws, 'SIM-000002');
        expect(faReconcile($this->ws)->findingsFor('R-3'))->toHaveCount(4);

        inWorkspace($this->ws, function () use ($bill) {
            SimBill::query()->whereKey($bill->id)->update(['paid_amount' => 50000]);
            $empty = SimBill::query()->create([
                'sim_visit_id' => simPatient('SIM-000004')->visits()->sole()->id,
                'bill_number' => 'TG-UJI-0001', 'sim_payer_id' => simPatient('SIM-000004')->default_payer_id,
                'total_amount' => 0, 'paid_amount' => 0, 'status' => BillStatus::Final, 'finalized_at' => now(),
            ]);
        });

        $result = faReconcile($this->ws);
        expect($result->findingsFor('R-5'))->toHaveCount(1)
            ->and($result->findingsFor('R-5')[0]->refs)->toBe([$bill->bill_number])
            ->and($result->findingsFor('R-2'))->toHaveCount(1)
            ->and($result->findingsFor('R-2')[0]->refs)->toBe(['TG-UJI-0001'])
            ->and($result->counts())->toMatchArray(['R-1' => 1, 'R-2' => 1, 'R-3' => 4, 'R-4' => 1, 'R-5' => 1, 'R-6' => 0]); // tagihan kosong SIM-000004 juga belum memuat layanannya
    });

    it('memfinalisasi berita rekonsiliasi: catatan wajib bila ada temuan, salinannya tidak berubah', function () {
        $finalize = fn (?string $notes, SimRole $role = SimRole::FinanceOfficer) => asSimRole($this->ws, $role,
            fn () => app(FinalizeReconciliation::class)->handle('2027-02-01', '2027-02-15', $notes));

        expect(fn () => $finalize(null))->toThrow(BusinessRuleException::class, 'catatan tindak lanjut')
            ->and(fn () => $finalize('Catatan', SimRole::Cashier))->toThrow(AuthorizationException::class);

        $rek = $finalize('Pembayaran ganda SIM-000014 diajukan koreksi; tagihan riwayat dibuat kasir.');
        expect($rek->reconciliation_number)->toBe('REK-0001')
            ->and(collect($rek->findings)->pluck('code')->unique()->sort()->values()->all())->toBe(['R-1', 'R-3', 'R-4'])
            ->and($rek->summary['balances'][0]['rm_number'])->toBe('SIM-000014')
            ->and($rek->summary['billed'])->toEqual(100000);

        $second = inWorkspace($this->ws, fn () => faDuplicateBill($this->ws)->payments()->orderByDesc('paid_at')->first());
        asSimRole($this->ws, SimRole::Approver, fn () => app(CorrectPayment::class)->handle($second, 'Pembayaran ganda dikoreksi'));

        expect(SimReconciliation::query()->withoutGlobalScopes()->find($rek->id)->findings)->toHaveCount(count($rek->findings));
        expect(Activity::query()->where('event', 'reconciliation_finalized')->sole()->properties['findings']['R-1'])->toBe(1);

        expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeReconciliation::class)->handle('2027-02-10', '2027-02-01')))->toThrow(BusinessRuleException::class, 'sesudah')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeReconciliation::class)->handle('2027-02-01', '2027-02-20')))->toThrow(BusinessRuleException::class, 'hari ini')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeReconciliation::class)->handle('2025-01-01', '2027-02-01')))->toThrow(BusinessRuleException::class, 'satu tahun')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeReconciliation::class)->handle('', '2027-02-01')))->toThrow(BusinessRuleException::class, 'Isi tanggal');
    });

    it('meringkas kas masuk kasir dan kas keluar ke pemasok', function () {
        $bill = faFinalBill($this->ws, 'SIM-000002');
        asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::NonCash, 190000));
        $jkn = faFinalBill($this->ws, 'SIM-000001');
        asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($jkn, PaymentMethod::Guarantor, 100000));

        $flow = inWorkspace($this->ws, fn () => app(CashFlowSummary::class)->for(CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-15')));
        expect($flow)->toMatchArray([
            'cash' => 200000.0, // pembayaran ganda SIM-000014 belum dikoreksi
            'non_cash' => 190000.0,
            'guarantor' => 100000.0,
            'cash_in' => 390000.0,
            'supplier_out' => 0.0,
            'net' => 390000.0,
            'receipts' => 4,
        ]);
    });
});

describe('hak akses dan isolasi', function () {
    it('memetakan tindakan baru ke peran sesuai rancangan', function () {
        expect(SimRole::Cashier->can(SimAbility::RequestBillAdjustment))->toBeTrue()
            ->and(SimRole::Cashier->can(SimAbility::ViewReconciliation))->toBeTrue()
            ->and(SimRole::Cashier->can(SimAbility::ManageReconciliation))->toBeFalse()
            ->and(SimRole::FinanceOfficer->can(SimAbility::ManageCostSheets))->toBeTrue()
            ->and(SimRole::FinanceOfficer->can(SimAbility::ManageReconciliation))->toBeTrue()
            ->and(SimRole::FinanceOfficer->can(SimAbility::RequestBillAdjustment))->toBeFalse()
            ->and(SimRole::Approver->can(SimAbility::ApproveFinance))->toBeTrue()
            ->and(SimRole::Approver->can(SimAbility::ManageCostSheets))->toBeFalse()
            ->and(SimRole::Executive->can(SimAbility::ViewReconciliation))->toBeFalse();

        app(CurrentWorkspace::class)->run($this->ws, function () {
            $gate = app(SimGate::class);
            expect($gate->allows(SimAbility::ViewReconciliation))->toBeTrue()
                ->and($gate->allows(SimAbility::ManageReconciliation))->toBeFalse()
                ->and($gate->allows(SimAbility::ManageCostSheets))->toBeFalse();
        }, supervisor: true);
    });

    it('reset memulihkan jebakan pembayaran ganda dan menghapus hasil kerja; workspace lain terisolasi', function () {
        $bill = faFinalBill($this->ws, 'SIM-000002');
        faAdjust($this->ws, $bill, ['amount' => -10000]);
        faSaveSheet($this->ws);
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(FinalizeReconciliation::class)->handle('2027-02-01', '2027-02-15', 'Catatan tindak lanjut'));
        $second = inWorkspace($this->ws, fn () => faDuplicateBill($this->ws)->payments()->orderByDesc('paid_at')->first());
        asSimRole($this->ws, SimRole::Approver, fn () => app(CorrectPayment::class)->handle($second, 'Pembayaran ganda dikoreksi'));

        $other = seededWorkspace('B');
        expect(inWorkspace($other, fn () => [SimBillAdjustment::query()->count(), SimCostSheet::query()->count(), SimReconciliation::query()->count(), (float) faDuplicateBill($other)->paid_amount]))
            ->toBe([0, 0, 0, 200000.0]);

        app(WorkspaceData::class)->wipe($this->ws);
        app(SimWorkspaceSeeder::class)->seed($this->ws->refresh(), rsuDataset());

        inWorkspace($this->ws, function () {
            expect(SimBillAdjustment::query()->count())->toBe(0)
                ->and(SimCostSheet::query()->count())->toBe(0)
                ->and(SimReconciliation::query()->count())->toBe(0)
                ->and(SimBill::query()->count())->toBe(8) // SIM-000014 + 7 tagihan kasus klaim bulan lalu
                ->and(SimVisit::query()->count())->toBe(13);
        });

        expect((float) faDuplicateBill($this->ws)->paid_amount)->toBe(200000.0)
            ->and(faReconcile($this->ws)->findingsFor('R-1'))->toHaveCount(1);
    });
});
