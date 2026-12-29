<?php

use App\Actions\Simulation\Claims\DeleteClaimDraft;
use App\Actions\Simulation\Claims\RecordClaimPayment;
use App\Actions\Simulation\Claims\SaveClaimDraft;
use App\Actions\Simulation\Claims\SubmitClaim;
use App\Actions\Simulation\Claims\TransferClaimItemToPatient;
use App\Actions\Simulation\Finance\SaveCostSheet;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Actions\Simulation\Ledger\PostJournals;
use App\Actions\Simulation\Ledger\ProposeJournals;
use App\Actions\Simulation\Payroll\CancelPayroll;
use App\Actions\Simulation\Payroll\DecidePayroll;
use App\Actions\Simulation\Payroll\PayPayroll;
use App\Actions\Simulation\Payroll\PreparePayroll;
use App\Actions\Simulation\Payroll\RecalculatePayroll;
use App\Actions\Simulation\Payroll\RemitPayrollDeductions;
use App\Actions\Simulation\Payroll\SubmitPayroll;
use App\Enums\ClaimFollowUp;
use App\Enums\ClaimKind;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\CostLineSource;
use App\Enums\JournalSourceType;
use App\Enums\MedicalRecordStatus;
use App\Enums\PayrollGroup;
use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Grading\AnswerKey;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalLine;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimPayroll;
use App\Models\Simulation\SimPayrollLine;
use App\Models\Simulation\SimServiceType;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Claims\ClaimReadiness;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Finance\CashFlowSummary;
use App\Simulation\Finance\ReceivablesReport;
use Carbon\CarbonImmutable;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;

/*
 * U-05B pengembangan (langkah 24-4): penggajian & klaim penjamin.
 * Rancangan: docs/erd/20-u05b-pengembangan.md. Tanggal uji 15 Feb 2027 → bulan lalu = Januari 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class); // kode diagnosis riwayat paket (VK-4 & kelompok kasus)
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function prForwardRecap(SimWorkspace $ws): void
{
    asSimRole($ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01'));
}

function prPrepare(SimWorkspace $ws, string $period = '2027-01'): SimPayroll
{
    return asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PreparePayroll::class)->handle($period))->refresh();
}

function prLine(SimPayroll $payroll, string $number): SimPayrollLine
{
    return $payroll->lines()->whereHas('employee', fn ($query) => $query->where('employee_number', $number))->firstOrFail();
}

/** Daftar gaji Januari sampai disetujui (rekap lembur diteruskan dulu). */
function prApproved(SimWorkspace $ws): SimPayroll
{
    prForwardRecap($ws);
    $payroll = prPrepare($ws);
    asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SubmitPayroll::class)->handle($payroll));

    return asSimRole($ws, SimRole::Approver, fn () => app(DecidePayroll::class)->handle($payroll->refresh(), true))->refresh();
}

/**
 * Usulkan lalu posting semua dokumen sumber jenis itu.
 *
 * @return list<SimJournal>
 */
function prJournals(SimWorkspace $ws, JournalSourceType $type): array
{
    return asSimRole($ws, SimRole::FinanceOfficer, function () use ($type) {
        $result = app(ProposeJournals::class)->handle($type, null, null);

        return app(PostJournals::class)->handle(array_map(fn ($journal) => $journal->id, $result->created));
    });
}

/** @return list<array{0: string, 1: ?string, 2: float, 3: float}> */
function prLines(SimJournal $journal): array
{
    return $journal->lines()->with(['account', 'costCenter'])->get()
        ->map(fn (SimJournalLine $line) => [$line->account->code, $line->costCenter?->code, (float) $line->debit, (float) $line->credit])
        ->all();
}

/** @return array{code: string, title: string, severity: string, details: list<string>, note: ?string} */
function prCheck(SimPayroll $payroll, string $code): array
{
    return collect($payroll->checks)->firstWhere('code', $code);
}

/** @return list<string> kode pemeriksaan verifikator yang gagal */
function prFailed(SimClaimItem $item): array
{
    return collect($item->reasons)->where('passed', false)->pluck('code')->values()->all();
}

function prPayer(string $code): SimPayer
{
    return SimPayer::query()->where('code', $code)->firstOrFail();
}

/** Berkas klaim reguler Januari untuk semua kunjungan yang siap, sudah diajukan ke verifikator tiruan. */
function prSubmittedClaim(SimWorkspace $ws, string $payer = 'JKN'): SimClaim
{
    return asSimRole($ws, SimRole::FinanceOfficer, function () use ($payer) {
        $ready = app(ClaimReadiness::class)->ready(prPayer($payer), CarbonImmutable::parse('2027-01-01'), ClaimKind::Regular);
        $claim = app(SaveClaimDraft::class)->handle([
            'sim_payer_id' => prPayer($payer)->id,
            'service_month' => '2027-01',
            'kind' => ClaimKind::Regular->value,
            'visit_ids' => $ready->map(fn ($row) => $row->visit->id)->all(),
        ]);

        return app(SubmitClaim::class)->handle($claim)->refresh();
    });
}

function prItem(SimClaim $claim, string $rm): SimClaimItem
{
    return $claim->items()->whereHas('visit.patient', fn ($query) => $query->where('rm_number', $rm))->firstOrFail();
}

describe('penggajian', function () {
    it('daftar gaji Januari cocok dengan kunci paket: 25 pegawai, bruto Rp114.475.000, neto Rp110.403.500', function () {
        prForwardRecap($this->ws);
        $payroll = prPrepare($this->ws);
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['payroll'];

        inWorkspace($this->ws, function () use ($payroll, $expected) {
            expect($payroll->payroll_number)->toBe('DG-2027-01')
                ->and($payroll->status)->toBe(PayrollStatus::Draft)
                ->and($payroll->employee_count)->toBe($expected['employees'])
                ->and((float) $payroll->total_salary)->toBe((float) $expected['salary'])
                ->and((float) $payroll->total_overtime)->toBe((float) $expected['overtime'])
                ->and((float) $payroll->total_gross)->toBe((float) $expected['gross'])
                ->and((float) $payroll->total_contribution)->toBe((float) $expected['contribution'])
                ->and((float) $payroll->total_tax)->toBe((float) $expected['tax'])
                ->and((float) $payroll->total_net)->toBe((float) $expected['net'])
                ->and(prCheck($payroll, 'PG-1')['details'])->toBe([])
                ->and(prCheck($payroll, 'PG-4')['details'])->toBe([]);

            foreach ($expected['examples'] as $number => $row) {
                $line = prLine($payroll, $number);
                expect([(float) $line->gross, (float) $line->contribution, (float) $line->tax, (float) $line->net])
                    ->toBe([(float) $row['gross'], (float) $row['contribution'], (float) $row['tax'], (float) $row['net']]);
            }
        });
    });

    it('PG-1 memperingatkan lembur disetujui yang belum diteruskan; setelah diteruskan, hitung ulang memasukkannya', function () {
        $payroll = prPrepare($this->ws);
        $pg1 = prCheck($payroll, 'PG-1');

        expect($pg1['severity'])->toBe('warning')
            ->and($pg1['details'])->toHaveCount(3) // LB-0001–LB-0003 Januari
            ->and((float) $payroll->total_overtime)->toBe(0.0);

        prForwardRecap($this->ws);
        $payroll = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RecalculatePayroll::class)->handle($payroll))->refresh();

        expect((float) $payroll->total_overtime)->toBe(425000.0)
            ->and(prCheck($payroll, 'PG-1')['details'])->toBe([]);
    });

    it('PG-4 menolak daftar gaji kedua untuk bulan yang sama; setelah dibatalkan, susun ulang mendapat nomor DG-2027-01-2', function () {
        $first = prPrepare($this->ws);

        expect(fn () => prPrepare($this->ws))->toThrow(BusinessRuleException::class, 'DG-2027-01 untuk bulan ini sudah ada');

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(CancelPayroll::class)->handle($first, 'Salah bulan, disusun ulang'));
        $second = prPrepare($this->ws);

        expect($first->refresh()->status)->toBe(PayrollStatus::Cancelled)
            ->and($second->payroll_number)->toBe('DG-2027-01-2');
    });

    it('menolak bulan yang belum berjalan dan bulan sebelum saldo awal', function () {
        expect(fn () => prPrepare($this->ws, '2027-03'))->toThrow(BusinessRuleException::class, 'belum berjalan')
            ->and(fn () => prPrepare($this->ws, '2026-12'))->toThrow(BusinessRuleException::class, 'sejak saldo awal');
    });

    it('alur ajukan → setujui → bayar (BKK) → setor potongan (BKK); mengembalikan wajib beralasan', function () {
        prForwardRecap($this->ws);
        $payroll = prPrepare($this->ws);
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitPayroll::class)->handle($payroll));

        expect(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(DecidePayroll::class)->handle($payroll->refresh(), false, '')))
            ->toThrow(BusinessRuleException::class);

        asSimRole($this->ws, SimRole::Approver, fn () => app(DecidePayroll::class)->handle($payroll->refresh(), false, 'Periksa lagi tunjangan jabatan'));
        expect($payroll->refresh()->status)->toBe(PayrollStatus::Returned);

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitPayroll::class)->handle($payroll));
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecidePayroll::class)->handle($payroll->refresh(), true));
        $payroll = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PayPayroll::class)->handle($payroll->refresh()))->refresh();

        expect($payroll->status)->toBe(PayrollStatus::Paid)
            ->and($payroll->payment_number)->toStartWith('BKK-');

        $payroll = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RemitPayrollDeductions::class)->handle($payroll))->refresh();

        expect($payroll->remittance_number)->toStartWith('BKK-')
            ->and($payroll->remittance_number)->not->toBe($payroll->payment_number)
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RemitPayrollDeductions::class)->handle($payroll)))->toThrow(BusinessRuleException::class);

        $flow = inWorkspace($this->ws, fn () => app(CashFlowSummary::class)->for(CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28')));
        expect($flow['payroll_out'])->toBe(110403500.0)
            ->and($flow['deduction_out'])->toBe(4071500.0);
    });

    it('pegawai mitra tidak digaji, honorer menerima honor tetap tanpa iuran', function () {
        $payroll = prPrepare($this->ws);

        inWorkspace($this->ws, function () use ($payroll) {
            $partner = SimEmployee::query()->where('payroll_group', PayrollGroup::None->value)->first();
            $honorary = $payroll->lines()->where('payroll_group', PayrollGroup::Honorarium->value)->first();

            expect($partner)->not->toBeNull()
                ->and($payroll->lines()->where('sim_employee_id', $partner->id)->exists())->toBeFalse()
                ->and($honorary)->not->toBeNull()
                ->and((float) $honorary->allowance)->toBe(0.0)
                ->and((float) $honorary->contribution)->toBe(0.0);
        });
    });

    it('menghitung prorata pegawai yang mulai bekerja di tengah bulan', function () {
        inWorkspace($this->ws, fn () => SimEmployee::query()->where('employee_number', 'PGW-016')->update(['started_on' => '2027-01-17']));
        $payroll = prPrepare($this->ws);

        inWorkspace($this->ws, function () use ($payroll) {
            $line = prLine($payroll, 'PGW-016');
            $employee = $line->employee;
            $full = (float) $employee->base_salary + (float) $employee->allowance;

            expect($line->days_paid)->toBe(15)
                ->and($line->days_in_month)->toBe(31)
                ->and((float) $line->salary_amount)->toBe(round($full * 15 / 31))
                ->and(prCheck($payroll, 'PG-3')['details'])->not->toBeEmpty();
        });
    });

    it('lembar biaya menarik gaji & tunjangan per pusat biaya dari daftar gaji disetujui (tanpa lembur)', function () {
        $payroll = prApproved($this->ws);

        inWorkspace($this->ws, function () use ($payroll) {
            $center = SimCostCenter::query()->where('code', 'PB-04')->firstOrFail();
            $expected = round((float) $payroll->lines->sum(fn (SimPayrollLine $line) => collect($line->cost_split)
                ->where('cost_center_id', $center->id)->sum('salary')), 2);

            $sheet = asSimRole(test()->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle([
                'sim_cost_center_id' => $center->id,
                'sim_service_type_id' => SimServiceType::query()->where('code', 'IGD-TRIASE')->value('id'),
                'period' => '2027-01',
                'volume_source' => 'manual',
                'volume' => 100,
                'volume_note' => 'Kasus latihan dosen',
                'lines' => [['kind' => 'direct', 'source' => CostLineSource::Payroll->value, 'description' => '', 'amount' => '']],
            ]));
            $line = $sheet->lines()->where('source', CostLineSource::Payroll->value)->sole();

            expect($expected)->toBeGreaterThan(0)
                ->and((float) $line->amount)->toBe($expected)
                ->and($line->source_meta['numbers'])->toBe(['DG-2027-01']);
        });
    });

    it('jurnal daftar gaji, pembayaran gaji, dan setoran potongan seimbang', function () {
        $payroll = prApproved($this->ws);
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PayPayroll::class)->handle($payroll));
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RemitPayrollDeductions::class)->handle($payroll->refresh()));

        inWorkspace($this->ws, function () {
            $expense = collect(prJournals(test()->ws, JournalSourceType::Payroll))->sole();
            $paid = collect(prJournals(test()->ws, JournalSourceType::PayrollPayment))->sole();
            $remit = collect(prJournals(test()->ws, JournalSourceType::DeductionRemittance))->sole();
            $lines = collect(prLines($expense));

            expect($expense->journal_date->toDateString())->toBe('2027-01-31')
                ->and((float) $expense->total_debit)->toBe(114475000.0)
                ->and((float) $lines->where(0, '5.2.01')->sum(2))->toBe(114475000.0)
                ->and($lines->where(0, '5.2.01')->pluck(1)->filter()->count())->toBe($lines->where(0, '5.2.01')->count())
                ->and($lines->where(0, '2.1.02')->sum(3))->toBe(110403500.0)
                ->and($lines->where(0, '2.1.03')->sum(3))->toBe(4071500.0)
                ->and(prLines($paid))->toBe([['2.1.02', null, 110403500.0, 0.0], ['1.1.02', null, 0.0, 110403500.0]])
                ->and(prLines($remit))->toBe([['2.1.03', null, 4071500.0, 0.0], ['1.1.02', null, 0.0, 4071500.0]]);
        });
    });
});

describe('klaim penjamin', function () {
    it('daftar siap klaim Januari: 6 kunjungan JKN dan 1 kunjungan asuransi', function () {
        inWorkspace($this->ws, function () {
            $month = CarbonImmutable::parse('2027-01-01');
            $jkn = app(ClaimReadiness::class)->ready(prPayer('JKN'), $month, ClaimKind::Regular);
            $insurance = app(ClaimReadiness::class)->ready(prPayer('ASR'), $month, ClaimKind::Regular);

            expect($jkn)->toHaveCount(6)
                ->and(round($jkn->sum(fn ($row) => $row->guarantorShare), 2))->toBe(1380000.0)
                ->and($insurance)->toHaveCount(1)
                ->and($insurance->first()->visit->patient->rm_number)->toBe('SIM-000008');
        });
    });

    it('verifikator tiruan: 4 layak (Rp1.330.000, selisih +Rp150.000), SIM-000019 pending, SIM-000012 tidak layak', function () {
        $claim = prSubmittedClaim($this->ws);
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['claim_jkn'];

        inWorkspace($this->ws, function () use ($claim, $expected) {
            $eligible = $claim->items()->where('result', ClaimResult::Eligible->value)->get();

            expect($claim->claim_number)->toStartWith('KLM-')
                ->and($claim->status)->toBe(ClaimStatus::Verified)
                ->and($claim->verification_reference)->toStartWith('TIRUAN-')
                ->and($eligible)->toHaveCount($expected['eligible'])
                ->and(round((float) $eligible->sum('guarantor_amount'), 2))->toBe((float) $expected['eligible_bill_amount'])
                ->and((float) $claim->approved_amount)->toBe((float) $expected['approved_amount'])
                ->and(round((float) $eligible->sum('difference'), 2))->toBe((float) $expected['difference'])
                ->and(prItem($claim, 'SIM-000019')->result)->toBe(ClaimResult::Pending)
                ->and(prFailed(prItem($claim, 'SIM-000019')))->toBe(['VK-3'])
                ->and(prItem($claim, 'SIM-000012')->result)->toBe(ClaimResult::Rejected)
                ->and(prFailed(prItem($claim, 'SIM-000012')))->toBe(['VK-1'])
                ->and(prItem($claim, 'SIM-000017')->tariff->code)->toBe('RI-01');
        });
    });

    it('pembayaran klaim (BKM) mengurangi piutang penjamin dan dijurnal Dr Bank / Cr Piutang penjamin / Cr Selisih klaim', function () {
        $claim = prSubmittedClaim($this->ws);

        $before = inWorkspace($this->ws, fn () => ReceivablesReport::totals(app(ReceivablesReport::class)->rows(CarbonImmutable::parse('2027-02-15'))));
        $claim = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RecordClaimPayment::class)->handle($claim))->refresh();
        $after = inWorkspace($this->ws, fn () => ReceivablesReport::totals(app(ReceivablesReport::class)->rows(CarbonImmutable::parse('2027-02-15'))));

        expect($claim->status)->toBe(ClaimStatus::Paid)
            ->and($claim->receipt_number)->toStartWith('BKM-')
            ->and(round($before['guarantor_total'] - $after['guarantor_total'], 2))->toBe(1180000.0);

        inWorkspace($this->ws, function () {
            $journal = collect(prJournals(test()->ws, JournalSourceType::ClaimPayment))->sole();

            expect(prLines($journal))->toBe([
                ['1.1.02', null, 1330000.0, 0.0],
                ['1.2.02', null, 0.0, 1180000.0],
                ['4.1.06', null, 0.0, 150000.0],
            ]);
        });

        $flow = inWorkspace($this->ws, fn () => app(CashFlowSummary::class)->for(CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28')));
        expect($flow['claim_in'])->toBe(1330000.0);
    });

    it('kunjungan pending diajukan ulang setelah RME final: berkas susulan RJ-01 Rp120.000', function () {
        $claim = prSubmittedClaim($this->ws);
        inWorkspace($this->ws, fn () => SimMedicalRecord::query()->whereHas('visit.patient', fn ($query) => $query->where('rm_number', 'SIM-000019'))
            ->update(['status' => MedicalRecordStatus::Final->value, 'finalized_at' => now()]));

        $resubmission = asSimRole($this->ws, SimRole::FinanceOfficer, function () {
            $ready = app(ClaimReadiness::class)->ready(prPayer('JKN'), CarbonImmutable::parse('2027-01-01'), ClaimKind::Resubmission);
            expect($ready)->toHaveCount(1);

            $draft = app(SaveClaimDraft::class)->handle([
                'sim_payer_id' => prPayer('JKN')->id, 'service_month' => '2027-01', 'kind' => ClaimKind::Resubmission->value,
                'visit_ids' => [$ready->first()->visit->id],
            ]);

            return app(SubmitClaim::class)->handle($draft)->refresh();
        });

        inWorkspace($this->ws, function () use ($claim, $resubmission) {
            $item = prItem($resubmission, 'SIM-000019');

            expect($item->result)->toBe(ClaimResult::Eligible)
                ->and($item->tariff->code)->toBe('RJ-01')
                ->and((float) $resubmission->approved_amount)->toBe(120000.0)
                ->and(prItem($claim->refresh(), 'SIM-000019')->follow_up)->toBe(ClaimFollowUp::Resubmitted);
        });
    });

    it('kunjungan tidak layak dialihkan ke tanggungan pasien: piutang pasien Rp100.000', function () {
        $claim = prSubmittedClaim($this->ws);
        $item = inWorkspace($this->ws, fn () => prItem($claim, 'SIM-000012'));

        expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(TransferClaimItemToPatient::class)->handle($item)))
            ->toThrow(AuthorizationException::class);

        asSimRole($this->ws, SimRole::Approver, fn () => app(TransferClaimItemToPatient::class)->handle($item, 'Kartu tidak aktif, ditagihkan ke pasien'));

        inWorkspace($this->ws, function () use ($item) {
            $item->refresh();
            $row = collect(app(ReceivablesReport::class)->rows(CarbonImmutable::parse('2027-02-15')))
                ->first(fn ($row) => $row->bill->visit->patient->rm_number === 'SIM-000012');

            expect($item->follow_up)->toBe(ClaimFollowUp::TransferredToPatient)
                ->and($row->patient)->toBe(100000.0)
                ->and($row->guarantor)->toBe(0.0);
        });
    });

    it('klaim asuransi dibayar sesuai tagihan Rp175.000 tanpa selisih', function () {
        $claim = prSubmittedClaim($this->ws, 'ASR');

        expect((float) $claim->approved_amount)->toBe(175000.0)
            ->and(inWorkspace($this->ws, fn () => (float) prItem($claim, 'SIM-000008')->difference))->toBe(0.0);
    });

    it('berkas draf bisa dihapus dan kunjungannya siap diklaim lagi', function () {
        $claim = asSimRole($this->ws, SimRole::FinanceOfficer, function () {
            $ready = app(ClaimReadiness::class)->ready(prPayer('JKN'), CarbonImmutable::parse('2027-01-01'), ClaimKind::Regular);

            return app(SaveClaimDraft::class)->handle(['sim_payer_id' => prPayer('JKN')->id, 'service_month' => '2027-01', 'visit_ids' => [$ready->first()->visit->id]]);
        });

        expect(inWorkspace($this->ws, fn () => app(ClaimReadiness::class)->ready(prPayer('JKN'), CarbonImmutable::parse('2027-01-01'), ClaimKind::Regular)))->toHaveCount(5);

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DeleteClaimDraft::class)->handle($claim));

        expect(inWorkspace($this->ws, fn () => app(ClaimReadiness::class)->ready(prPayer('JKN'), CarbonImmutable::parse('2027-01-01'), ClaimKind::Regular)))->toHaveCount(6);
    });
});

describe('hak akses', function () {
    it('memetakan tindakan penggajian, klaim, dan tutup buku ke peran sesuai rancangan', function () {
        expect(SimRole::FinanceOfficer->can(SimAbility::ManagePayroll))->toBeTrue()
            ->and(SimRole::FinanceOfficer->can(SimAbility::ManageClaims))->toBeTrue()
            ->and(SimRole::FinanceOfficer->can(SimAbility::ApprovePayroll))->toBeFalse()
            ->and(SimRole::FinanceOfficer->can(SimAbility::CloseBooks))->toBeFalse()
            ->and(SimRole::Approver->can(SimAbility::ApprovePayroll))->toBeTrue()
            ->and(SimRole::Approver->can(SimAbility::CloseBooks))->toBeTrue()
            ->and(SimRole::Approver->can(SimAbility::ManageClaims))->toBeFalse()
            ->and(SimRole::Cashier->can(SimAbility::ManageClaims))->toBeFalse()
            ->and(SimRole::Executive->can(SimAbility::ViewFinancialStatements))->toBeTrue()
            ->and(SimRole::HrOfficer->can(SimAbility::ViewPayroll))->toBeFalse();
    });

    it('kasir tidak bisa menyusun gaji maupun klaim; Pemberi Persetujuan tidak bisa menyusun gaji', function () {
        expect(fn () => asSimRole($this->ws, SimRole::Cashier, fn () => app(PreparePayroll::class)->handle('2027-01')))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(PreparePayroll::class)->handle('2027-01')))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Cashier, fn () => app(SaveClaimDraft::class)->handle(['sim_payer_id' => 1, 'service_month' => '2027-01', 'visit_ids' => [1]])))
            ->toThrow(AuthorizationException::class);
    });

    it('ruang Puskesmas tidak punya penggajian maupun klaim', function () {
        $ws = puskesmasWorkspace('P');

        expect(fn () => asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PreparePayroll::class)->handle('2027-01')))->toThrow(BusinessRuleException::class)
            ->and(fn () => asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SaveClaimDraft::class)->handle(['sim_payer_id' => 1, 'service_month' => '2027-01', 'visit_ids' => [1]])))
            ->toThrow(BusinessRuleException::class);
    });
});

describe('kunci jawaban jebakan klaim', function () {
    it('menandai SIM-000019 sesuai setelah berkas susulan layak dan SIM-000012 sesuai setelah dialihkan ke pasien', function () {
        $rows = fn () => collect((new AnswerKey($this->ws))->checks())->keyBy('key');

        expect($rows()['trap.claim_record_not_final']['status'])->toBe('pending')
            ->and($rows()['trap.claim_inactive_member']['status'])->toBe('pending');

        $claim = prSubmittedClaim($this->ws);
        expect($rows()['trap.claim_record_not_final']['actual'])->toContain('Pending di '.$claim->claim_number);

        $item = inWorkspace($this->ws, fn () => prItem($claim, 'SIM-000012'));
        asSimRole($this->ws, SimRole::Approver, fn () => app(TransferClaimItemToPatient::class)->handle($item));
        inWorkspace($this->ws, fn () => SimMedicalRecord::query()->whereHas('visit.patient', fn ($query) => $query->where('rm_number', 'SIM-000019'))
            ->update(['status' => MedicalRecordStatus::Final->value, 'finalized_at' => now()]));
        asSimRole($this->ws, SimRole::FinanceOfficer, function () {
            $ready = app(ClaimReadiness::class)->ready(prPayer('JKN'), CarbonImmutable::parse('2027-01-01'), ClaimKind::Resubmission);
            $draft = app(SaveClaimDraft::class)->handle(['sim_payer_id' => prPayer('JKN')->id, 'service_month' => '2027-01', 'kind' => ClaimKind::Resubmission->value, 'visit_ids' => [$ready->first()->visit->id]]);
            app(SubmitClaim::class)->handle($draft);
        });

        expect($rows()['trap.claim_record_not_final']['status'])->toBe('match')
            ->and($rows()['trap.claim_inactive_member']['status'])->toBe('match')
            ->and($rows()['trap.claim_inactive_member']['actual'])->toContain(rupiah(100000))
            ->and($rows()['trap.claim_inactive_member']['unit'])->toBe('U-05B');
    });
});
