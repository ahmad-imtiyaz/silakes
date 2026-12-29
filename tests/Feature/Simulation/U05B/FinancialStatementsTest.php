<?php

use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Actions\Simulation\Ledger\DecideFinancialStatements;
use App\Actions\Simulation\Ledger\DecideJournal;
use App\Actions\Simulation\Ledger\PostJournals;
use App\Actions\Simulation\Ledger\ProposeJournals;
use App\Actions\Simulation\Ledger\SaveGeneralJournal;
use App\Actions\Simulation\Ledger\SubmitFinancialStatements;
use App\Actions\Simulation\Ledger\SubmitGeneralJournal;
use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Actions\Simulation\Payroll\DecidePayroll;
use App\Actions\Simulation\Payroll\PayPayroll;
use App\Actions\Simulation\Payroll\PreparePayroll;
use App\Actions\Simulation\Payroll\SubmitPayroll;
use App\Enums\AccountingPeriodStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\Statements\FinancialStatements;
use App\Simulation\Ledger\Statements\StatementChecks;
use App\Simulation\Ledger\Statements\StatementSet;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;

/*
 * U-05B pengembangan (langkah 24-4): laporan keuangan bulanan, pemeriksaan LK-1–LK-8, dan tutup buku.
 * Rancangan: docs/erd/20-u05b-pengembangan.md bagian D. Tanggal uji 15 Feb 2027 → buku pertama Januari 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

/** Usulkan lalu posting semua dokumen sumber bulan itu. */
function fsPostMonth(SimWorkspace $ws, string $period = '2027-01'): int
{
    return asSimRole($ws, SimRole::FinanceOfficer, function () use ($period) {
        $result = app(ProposeJournals::class)->handle(null, $period, null);
        app(PostJournals::class)->handle(array_map(fn ($journal) => $journal->id, $result->created));

        return count($result->created);
    });
}

function fsStatements(SimWorkspace $ws, string $period = '2027-01'): StatementSet
{
    return inWorkspace($ws, fn () => app(FinancialStatements::class)->for($period));
}

/** @return array<string, FinanceCheck> */
function fsChecks(SimWorkspace $ws, string $period = '2027-01'): array
{
    return inWorkspace($ws, fn () => collect(app(StatementChecks::class)->for(app(FinancialStatements::class)->for($period)))->keyBy('code')->all());
}

/** Jurnal umum utilitas Januari (kasus paket) disetujui & diposting. */
function fsUtilities(SimWorkspace $ws, string $date = '2027-01-20'): SimJournal
{
    $draft = asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, [
        'journal_date' => $date,
        'description' => 'Pembayaran tagihan listrik, air & kebersihan',
        'support_note' => 'Tagihan utilitas tiruan UTL-SIM-0001',
        'lines' => [
            ['account_id' => SimAccount::query()->where('code', '5.2.02')->value('id'), 'cost_center_id' => SimCostCenter::query()->where('code', 'PB-10')->value('id'), 'debit' => 4800000, 'credit' => 0],
            ['account_id' => SimAccount::query()->where('code', '1.1.02')->value('id'), 'cost_center_id' => null, 'debit' => 0, 'credit' => 4800000],
        ],
    ]));
    $submitted = asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SubmitGeneralJournal::class)->handle($draft));

    return asSimRole($ws, SimRole::Approver, fn () => app(DecideJournal::class)->approve($submitted));
}

/** Bulan Januari lengkap: gaji disetujui & dibayar, penyusutan ditetapkan, jurnal umum utilitas, semua dokumen diposting. */
function fsCompleteJanuary(SimWorkspace $ws): void
{
    asSimRole($ws, SimRole::HrOfficer, fn () => app(ForwardOvertimeRecap::class)->handle('2027-01'));
    $payroll = asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SubmitPayroll::class)->handle(app(PreparePayroll::class)->handle('2027-01')));
    $payroll = asSimRole($ws, SimRole::Approver, fn () => app(DecidePayroll::class)->handle($payroll->refresh(), true));
    asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PayPayroll::class)->handle($payroll));
    asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));
    fsUtilities($ws);
    fsPostMonth($ws);
}

function fsSubmit(SimWorkspace $ws, string $period = '2027-01', array $notes = []): SimAccountingPeriod
{
    return asSimRole($ws, SimRole::FinanceOfficer, fn () => app(SubmitFinancialStatements::class)->handle($period, $notes));
}

describe('laporan keuangan bulanan', function () {
    it('dari buku besar Januari: laba rugi, neraca seimbang, dan arus kas cocok dengan saldo kas', function () {
        fsCompleteJanuary($this->ws);
        $set = fsStatements($this->ws);

        // Pendapatan: 7 tagihan riwayat klaim Januari (JKN Rp1.380.000 + asuransi Rp175.000).
        // Beban: gaji bruto Rp114.475.000 + penyusutan Rp523.750 + utilitas Rp4.800.000.
        expect($set->income['total_revenue'])->toBe(1555000.0)
            ->and($set->income['total_expense'])->toBe(119798750.0)
            ->and($set->surplus())->toBe(-118243750.0)
            ->and(collect($set->income['expense'])->firstWhere('code', '5.2.01')['amount'])->toBe(114475000.0)
            ->and(round(collect($set->income['by_cost_center'])->sum('surplus'), 2))->toBe(-118243750.0)
            // Neraca: kas & bank 475 jt − 4,8 jt, piutang penjamin, aset bersih; utang gaji neto + potongan belum disetor.
            ->and($set->balance['total_assets'])->toBe(488851250.0)
            ->and($set->balance['total_liabilities'])->toBe(114475000.0)
            ->and($set->balance['total_equity'])->toBe(374376250.0)
            ->and($set->balance['balanced'])->toBeTrue()
            ->and(collect($set->balance['equity'])->last()['amount'])->toBe(-118243750.0)
            // Arus kas: saldo awal 475 jt, jurnal umum −4,8 jt (gaji dibayar Februari).
            ->and($set->cashFlow['opening'])->toBe(475000000.0)
            ->and($set->cashFlow['net_change'])->toBe(-4800000.0)
            ->and($set->cashFlow['closing'])->toBe(470200000.0)
            ->and($set->cashFlow['matches'])->toBeTrue()
            ->and($set->trialBalance['balanced'])->toBeTrue();
    });

    it('arus kas Februari memuat pembayaran gaji dan tetap cocok dengan saldo kas di neraca', function () {
        fsCompleteJanuary($this->ws);
        fsPostMonth($this->ws, '2027-02');
        $set = fsStatements($this->ws, '2027-02');
        $payroll = collect($set->cashFlow['operating'])->firstWhere('key', 'payroll');

        expect($payroll['amount'])->toBe(-110403500.0)
            ->and($set->cashFlow['opening'])->toBe(470200000.0)
            ->and($set->cashFlow['matches'])->toBeTrue()
            ->and($set->balance['balanced'])->toBeTrue();
    });
});

describe('pemeriksaan LK-1–LK-8', function () {
    it('LK-2 memblokir selama dokumen sumber Januari belum dijurnal', function () {
        $checks = fsChecks($this->ws);

        expect($checks['LK-2']->blocks())->toBeTrue()
            ->and($checks['LK-2']->details)->toHaveCount(14) // 7 tagihan + 7 pembayaran penjamin riwayat klaim
            ->and($checks['LK-1']->passed())->toBeTrue()
            ->and($checks['LK-8']->passed())->toBeTrue()
            ->and(fn () => fsSubmit($this->ws))->toThrow(BusinessRuleException::class, 'LK-2');
    });

    it('LK-3 memblokir jurnal umum Januari yang masih menunggu persetujuan', function () {
        fsPostMonth($this->ws);
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, [
            'journal_date' => '2027-01-20', 'description' => 'Utilitas', 'support_note' => 'UTL-SIM-0001',
            'lines' => [
                ['account_id' => SimAccount::query()->where('code', '5.2.02')->value('id'), 'debit' => 4800000, 'credit' => 0],
                ['account_id' => SimAccount::query()->where('code', '1.1.02')->value('id'), 'debit' => 0, 'credit' => 4800000],
            ],
        ]));

        expect(fsChecks($this->ws)['LK-3']->blocks())->toBeTrue();
    });

    it('LK-7 memperingatkan penyusutan Januari yang belum ditetapkan; peringatan wajib diberi catatan', function () {
        fsPostMonth($this->ws);
        $checks = fsChecks($this->ws);

        expect($checks['LK-7']->warns())->toBeTrue()
            ->and($checks['LK-7']->details)->toContain('Penyusutan aset Januari 2027 belum ditetapkan (menu Aset & Penyusutan).')
            ->and(collect($checks)->filter->blocks())->toBeEmpty()
            ->and(fn () => fsSubmit($this->ws))->toThrow(BusinessRuleException::class, 'LK-7');

        $period = fsSubmit($this->ws, notes: ['LK-7' => 'Penyusutan ditetapkan bulan depan (latihan)']);

        expect($period->status)->toBe(AccountingPeriodStatus::Submitted)
            ->and(collect($period->checks)->firstWhere('code', 'LK-7')['note'])->toBe('Penyusutan ditetapkan bulan depan (latihan)');
    });

    it('bulan lengkap lolos semua pemeriksaan', function () {
        fsCompleteJanuary($this->ws);

        expect(collect(fsChecks($this->ws))->reject->passed()->keys()->all())->toBe([]);
    });
});

describe('tutup buku', function () {
    it('ajukan → tetapkan: LKB-2027-01, angka dibekukan, dokumen Januari berikutnya dijurnal di Februari', function () {
        fsCompleteJanuary($this->ws);
        $submitted = fsSubmit($this->ws);

        expect($submitted->status)->toBe(AccountingPeriodStatus::Submitted)
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DecideFinancialStatements::class)->handle('2027-01', true)))
            ->toThrow(AuthorizationException::class);

        $closed = asSimRole($this->ws, SimRole::Approver, fn () => app(DecideFinancialStatements::class)->handle('2027-01', true))->refresh();

        expect($closed->status)->toBe(AccountingPeriodStatus::Closed)
            ->and($closed->statement_number)->toBe('LKB-2027-01')
            ->and($closed->closed_at)->not->toBeNull()
            ->and((float) $closed->statements['income']['surplus'])->toBe(-118243750.0)
            ->and($closed->statements['balance']['balanced'])->toBeTrue();

        // Jurnal umum bertanggal Januari kini ditolak (bulan tertutup).
        expect(fn () => fsUtilities($this->ws, '2027-01-25'))->toThrow(BusinessRuleException::class);
    });

    it('selama diajukan, jurnal baru bertanggal Januari ditahan; mengembalikan wajib beralasan lalu bulan terbuka lagi', function () {
        fsCompleteJanuary($this->ws);
        fsSubmit($this->ws);

        expect(fn () => fsUtilities($this->ws, '2027-01-28'))->toThrow(BusinessRuleException::class, 'sedang diajukan')
            ->and(fn () => fsSubmit($this->ws))->toThrow(BusinessRuleException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(DecideFinancialStatements::class)->handle('2027-01', false, '')))
            ->toThrow(BusinessRuleException::class);

        $returned = asSimRole($this->ws, SimRole::Approver, fn () => app(DecideFinancialStatements::class)->handle('2027-01', false, 'Lengkapi catatan jurnal umum'))->refresh();

        expect($returned->status)->toBe(AccountingPeriodStatus::Open)
            ->and($returned->decision_note)->toBe('Lengkapi catatan jurnal umum');

        fsUtilities($this->ws, '2027-01-28'); // bulan terbuka lagi (jurnal umum langsung terposting saat disetujui)
        expect(fsSubmit($this->ws)->status)->toBe(AccountingPeriodStatus::Submitted);
    });

    it('bulan berjalan belum bisa ditetapkan dan tutup buku harus berurutan', function () {
        expect(fn () => fsSubmit($this->ws, '2027-02'))->toThrow(BusinessRuleException::class, 'bulan berjalan')
            ->and(fn () => fsSubmit($this->ws, '2026-12'))->toThrow(BusinessRuleException::class, 'saldo awal');

        $this->travelTo(now()->setDate(2027, 3, 5));

        expect(fn () => fsSubmit($this->ws, '2027-02'))->toThrow(BusinessRuleException::class, 'berurutan');
    });

    it('Pemberi Persetujuan tidak bisa mengajukan; Pimpinan & dosen hanya membaca', function () {
        fsCompleteJanuary($this->ws);

        expect(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(SubmitFinancialStatements::class)->handle('2027-01')))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Executive, fn () => app(SubmitFinancialStatements::class)->handle('2027-01')))->toThrow(AuthorizationException::class);
    });
});
