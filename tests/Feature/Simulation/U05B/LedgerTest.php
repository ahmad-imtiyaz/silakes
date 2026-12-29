<?php

use App\Actions\Simulation\Billing\CorrectPayment;
use App\Actions\Simulation\Billing\DecideBillAdjustment;
use App\Actions\Simulation\Billing\FinalizeBill;
use App\Actions\Simulation\Billing\GenerateBill;
use App\Actions\Simulation\Billing\RecordPayment;
use App\Actions\Simulation\Billing\RequestBillAdjustment;
use App\Actions\Simulation\Finance\DecideSupplierInvoice;
use App\Actions\Simulation\Finance\PaySupplierInvoice;
use App\Actions\Simulation\Finance\RecordSupplierInvoice;
use App\Actions\Simulation\Finance\SaveAccount;
use App\Actions\Simulation\Finance\SubmitSupplierInvoice;
use App\Actions\Simulation\Ledger\DecideJournal;
use App\Actions\Simulation\Ledger\DeleteGeneralJournal;
use App\Actions\Simulation\Ledger\DeleteJournalProposals;
use App\Actions\Simulation\Ledger\PostJournals;
use App\Actions\Simulation\Ledger\ProposeJournals;
use App\Actions\Simulation\Ledger\RequestJournalReversal;
use App\Actions\Simulation\Ledger\SaveGeneralJournal;
use App\Actions\Simulation\Ledger\SaveJournalMapping;
use App\Actions\Simulation\Ledger\SubmitGeneralJournal;
use App\Actions\Simulation\Logistics\DecideAssetDisposal;
use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\RequestAssetDisposal;
use App\Enums\AccountingPeriodStatus;
use App\Enums\AccountType;
use App\Enums\AssetDisposalReason;
use App\Enums\BalanceSide;
use App\Enums\JournalAccountKey;
use App\Enums\JournalKind;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Enums\PaymentMethod;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SupplierPaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalLine;
use App\Models\Simulation\SimJournalMapping;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimServiceType;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Finance\IncomingSupplierInvoices;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\GeneralJournalCases;
use App\Simulation\Ledger\Ledger;
use App\Simulation\Ledger\PendingDocuments;
use App\Simulation\Ledger\ProposalResult;
use App\Simulation\SimGate;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05B pengembangan (langkah 24-2): jurnal berpasangan dan buku besar.
 * Rancangan: docs/erd/20-u05b-pengembangan.md. Tanggal uji 15 Feb 2027 → saldo awal 1 Jan 2027.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

/** Akun dari kodenya (di dalam workspace aktif). */
function ldgAccount(string $code): SimAccount
{
    return SimAccount::query()->where('code', $code)->firstOrFail();
}

/**
 * Baris jurnal sebagai [kode akun, kode pusat biaya, debit, kredit].
 *
 * @return list<array{0: string, 1: ?string, 2: float, 3: float}>
 */
function ldgLines(SimJournal $journal): array
{
    return $journal->lines()->with(['account', 'costCenter'])->get()
        ->map(fn (SimJournalLine $line) => [$line->account->code, $line->costCenter?->code, (float) $line->debit, (float) $line->credit])
        ->all();
}

/** Tagihan kunjungan riwayat pasien dibuat & difinalisasi kasir. */
function ldgFinalBill(SimWorkspace $ws, string $rm): SimBill
{
    return asSimRole($ws, SimRole::Cashier, function () use ($rm) {
        $visit = simPatient($rm)->visits()->orderBy('id')->firstOrFail();

        return app(FinalizeBill::class)->handle(app(GenerateBill::class)->handle($visit))->refresh();
    });
}

function ldgPropose(SimWorkspace $ws, ?JournalSourceType $type = null, ?string $period = null, ?array $keys = null): ProposalResult
{
    return asSimRole($ws, SimRole::FinanceOfficer, fn () => app(ProposeJournals::class)->handle($type, $period, $keys));
}

/**
 * Usulkan lalu posting dokumen sumber jenis itu (bila $ids diisi: hanya dokumen ber-id itu, karena riwayat paket
 * seperti tagihan SIM-000014 dan dua kuitansinya juga menunggu dijurnal); kembalikan jurnal terposting.
 *
 * @param  list<int>|null  $ids
 */
function ldgProposeAndPost(SimWorkspace $ws, JournalSourceType $type, ?array $ids = null): array
{
    $result = ldgPropose($ws, $type, keys: $ids === null ? null : array_map(fn (int $id) => "{$type->value}:{$id}", $ids));

    return asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PostJournals::class)->handle(array_map(fn ($journal) => $journal->id, $result->created)));
}

/** @return array<string, mixed> */
function ldgUtilitiesInput(string $date = '2027-01-20', float $debit = 4800000, float $credit = 4800000): array
{
    return inWorkspace(test()->ws, fn () => [
        'journal_date' => $date,
        'description' => 'Pembayaran tagihan listrik, air & kebersihan bulan lalu',
        'support_note' => 'Tagihan utilitas tiruan UTL-SIM-0001',
        'lines' => [
            ['account_id' => ldgAccount('5.2.02')->id, 'cost_center_id' => SimCostCenter::query()->where('code', 'PB-10')->value('id'), 'debit' => $debit, 'credit' => 0],
            ['account_id' => ldgAccount('1.1.02')->id, 'cost_center_id' => SimCostCenter::query()->where('code', 'PB-10')->value('id'), 'debit' => 0, 'credit' => $credit],
            ['account_id' => null, 'debit' => null, 'credit' => null], // baris kosong diabaikan
        ],
    ]);
}

describe('paket data', function () {
    it('memuat akun baru, pemetaan lengkap, dan jurnal saldo awal SA-0001 per 1 Jan 2027', function () {
        inWorkspace($this->ws, function () {
            $opening = SimJournal::query()->where('kind', JournalKind::Opening->value)->sole();

            expect(SimAccount::query()->whereIn('code', ['2.1.02', '2.1.03', '3.1.01', '4.1.06', '5.4.01', '5.4.02'])->count())->toBe(6)
                ->and(ldgAccount('3.1.01')->type)->toBe(AccountType::Equity)
                ->and(ldgAccount('1.3.02')->normalSide())->toBe(BalanceSide::Credit)
                ->and(ldgAccount('1.3.01')->normalSide())->toBe(BalanceSide::Debit)
                ->and(ldgAccount('4.1.06')->normalSide())->toBe(BalanceSide::Credit)
                ->and(SimJournalMapping::query()->count())->toBe(count(JournalAccountKey::cases()))
                ->and($opening->journal_number)->toBe('SA-0001')
                ->and($opening->journal_date->toDateString())->toBe('2027-01-01')
                ->and($opening->status)->toBe(JournalStatus::Posted)
                // 9 aset awal Rp33.660.000, akumulasi s.d. Desember Rp16.040.000; ekuitas penyeimbang.
                ->and(ldgLines($opening))->toBe([
                    ['1.1.01', null, 25000000.0, 0.0],
                    ['1.1.02', null, 450000000.0, 0.0],
                    ['1.3.01', null, 33660000.0, 0.0],
                    ['1.3.02', null, 0.0, 16040000.0],
                    ['3.1.01', null, 0.0, 492620000.0],
                ])
                ->and((float) $opening->total_debit)->toBe((float) $opening->total_credit)
                ->and((new AccountingPeriods)->months())->toBe(['2027-02', '2027-01']);
        });
    });

    it('menyimpan kasus jurnal umum utilitas bulan lalu dan hasil yang diharapkan', function () {
        $cases = GeneralJournalCases::for($this->ws);
        $expected = RsuSehatBersamaDataset::expectedResults()['U-05B']['ledger'];

        expect($cases)->toHaveCount(1)
            ->and($cases[0]->date->toDateString())->toBe('2027-01-20')
            ->and($cases[0]->amount)->toBe(4800000.0)
            ->and([$cases[0]->debitCode, $cases[0]->creditCode, $cases[0]->costCenterCode])->toBe(['5.2.02', '1.1.02', 'PB-10'])
            ->and($expected['depreciation_journal']['amount'])->toBe(523750)
            ->and($expected['general_journal']['amount'])->toBe(4800000);
    });

    it('ruang Puskesmas tidak punya jurnal berpasangan', function () {
        $ws = puskesmasWorkspace('P');

        inWorkspace($ws, fn () => expect(SimJournal::query()->count())->toBe(0)
            ->and((new AccountingPeriods)->openingDate())->toBeNull()
            ->and(app(PendingDocuments::class)->list())->toBeEmpty());
    });
});

describe('dokumen sumber → usulan → posting', function () {
    it('tagihan final menjadi usulan Dr Piutang pasien / Cr pendapatan per jenis layanan, lalu diposting JU-0001', function () {
        $bill = ldgFinalBill($this->ws, 'SIM-000002'); // REG 25.000 + KONS-UMUM 75.000 + LAB-DL 90.000

        // Riwayat paket sesudah saldo awal juga menunggu: tagihan SIM-000014 + dua kuitansi gandanya (11 Feb);
        // kasus klaim Januari (7 tagihan + 7 pembayaran penjamin) di luar saringan bulan ini.
        inWorkspace($this->ws, fn () => expect(app(PendingDocuments::class)->list(null, '2027-02')->map(fn ($d) => $d->number)->all())
            ->toBe(['TG-202702-0001', 'KW-202702-0001', 'KW-202702-0002', $bill->bill_number]));

        $result = ldgPropose($this->ws, keys: ["bill:{$bill->id}"]);
        $proposal = $result->created[0];

        expect($result->problems)->toBe([])
            ->and($proposal->status)->toBe(JournalStatus::Proposed)
            ->and($proposal->journal_number)->toBeNull()
            ->and($proposal->source_number)->toBe($bill->bill_number)
            ->and($proposal->journal_date->toDateString())->toBe($bill->finalized_at->toDateString());

        inWorkspace($this->ws, fn () => expect(ldgLines($proposal))->toBe([
            ['1.2.01', null, 190000.0, 0.0],
            ['4.1.05', null, 0.0, 25000.0],
            ['4.1.01', 'PB-01', 0.0, 75000.0],
            ['4.1.03', 'PB-05', 0.0, 90000.0],
        ])->and(app(PendingDocuments::class)->list(null, '2027-02')->count())->toBe(3));

        // Dokumen yang sudah diusulkan tidak bisa diusulkan lagi.
        expect(fn () => ldgPropose($this->ws, keys: ["bill:{$bill->id}"]))->toThrow(BusinessRuleException::class, 'Tidak ada dokumen sumber');

        $posted = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostJournals::class)->handle([$proposal->id]));

        expect($posted[0]->journal_number)->toBe('JU-0001')
            ->and($posted[0]->status)->toBe(JournalStatus::Posted)
            ->and($posted[0]->poster_sim_role)->toBe(SimRole::FinanceOfficer->value)
            ->and(Activity::query()->where('event', 'journal_posted')->count())->toBe(1);
    });

    it('kuitansi: tunai ke Kas, non-tunai ke Bank, penjamin memindahkan piutang; koreksi membalik', function () {
        $bill = ldgFinalBill($this->ws, 'SIM-000002');
        $insured = ldgFinalBill($this->ws, 'SIM-000004'); // penjamin Asuransi Sehat Sentosa

        [$cash, $guarantor, $nonCash] = asSimRole($this->ws, SimRole::Cashier, fn () => [
            app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 50000),
            app(RecordPayment::class)->handle($insured, PaymentMethod::Guarantor, 100000),
            app(RecordPayment::class)->handle($bill->refresh(), PaymentMethod::NonCash, 40000),
        ]);
        $correction = asSimRole($this->ws, SimRole::Approver, fn () => app(CorrectPayment::class)->handle($cash, 'Salah catat jumlah tunai (uji)'));

        $journals = ldgProposeAndPost($this->ws, JournalSourceType::Payment, [$cash->id, $guarantor->id, $nonCash->id, $correction->id]);
        $bySource = collect($journals)->keyBy('source_id');

        inWorkspace($this->ws, function () use ($bySource, $cash, $guarantor, $nonCash, $correction) {
            expect(ldgLines($bySource[$cash->id]))->toBe([['1.1.01', null, 50000.0, 0.0], ['1.2.01', null, 0.0, 50000.0]])
                ->and(ldgLines($bySource[$guarantor->id]))->toBe([['1.2.02', null, 100000.0, 0.0], ['1.2.01', null, 0.0, 100000.0]])
                ->and(ldgLines($bySource[$nonCash->id]))->toBe([['1.1.02', null, 40000.0, 0.0], ['1.2.01', null, 0.0, 40000.0]])
                ->and(ldgLines($bySource[$correction->id]))->toBe([['1.2.01', null, 50000.0, 0.0], ['1.1.01', null, 0.0, 50000.0]])
                ->and($bySource[$correction->id]->description)->toContain('Koreksi kuitansi '.$cash->receipt_number);
        });
    });

    it('koreksi rincian KTG- disetujui menambah atau mengurangi pendapatan rincian asal', function () {
        $bill = ldgFinalBill($this->ws, 'SIM-000002');
        $lab = inWorkspace($this->ws, fn () => $bill->items()->whereHas('visitService.serviceType', fn ($q) => $q->where('code', 'LAB-DL'))->sole());

        $adjustment = asSimRole($this->ws, SimRole::Cashier, fn () => app(RequestBillAdjustment::class)->handle($bill, ['description' => 'Pemeriksaan lab tertagih ganda (uji)', 'amount' => -90000, 'reason' => 'Rincian lab tercatat dua kali', 'sim_bill_item_id' => $lab->id]));
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBillAdjustment::class)->approve($adjustment));

        $journal = collect(ldgProposeAndPost($this->ws, JournalSourceType::BillAdjustment))->sole();

        inWorkspace($this->ws, fn () => expect(ldgLines($journal))->toBe([
            ['4.1.03', 'PB-05', 90000.0, 0.0],
            ['1.2.01', null, 0.0, 90000.0],
        ]));
    });

    it('tagihan pemasok disetujui → Dr belanja (pusat biaya lokasi) / Cr Utang; BKK → Dr Utang / Cr Bank', function () {
        $invoice = inWorkspace($this->ws, fn () => collect(app(IncomingSupplierInvoices::class)->all($this->ws))->firstWhere('number', 'TATS-0092'));
        asSimRole($this->ws, SimRole::GeneralWarehouse, function () {
            $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0002')->firstOrFail();
            app(ReceiveGoods::class)->handle($order, [['line_id' => $order->lines->sole()->id, 'delivered' => 10, 'accepted' => 10, 'batch_number' => 'TRM-UMM-001', 'expires_on' => '2028-01-31']]);
        });
        $recorded = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RecordSupplierInvoice::class)->handle($invoice->order, [
            'supplier_invoice_number' => $invoice->number,
            'invoice_date' => $invoice->date->toDateString(),
            'due_date' => $invoice->dueDate->toDateString(),
            'lines' => $invoice->formLines(),
        ]));
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitSupplierInvoice::class)->handle($recorded));

        // Belum disetujui → belum menjadi dokumen sumber.
        inWorkspace($this->ws, fn () => expect(app(PendingDocuments::class)->list(JournalSourceType::SupplierInvoice))->toBeEmpty());

        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideSupplierInvoice::class)->approve($recorded->refresh()));
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PaySupplierInvoice::class)->handle($recorded->refresh(), SupplierPaymentMethod::Transfer, 'TRF-SIM-0001'));

        $invoiceJournal = collect(ldgProposeAndPost($this->ws, JournalSourceType::SupplierInvoice))->sole();
        $paymentJournal = collect(ldgProposeAndPost($this->ws, JournalSourceType::SupplierPayment))->sole();

        inWorkspace($this->ws, fn () => expect(ldgLines($invoiceJournal))->toBe([
            ['5.1.03', 'PB-10', 550000.0, 0.0],
            ['2.1.01', null, 0.0, 550000.0],
        ])->and(ldgLines($paymentJournal))->toBe([
            ['2.1.01', null, 550000.0, 0.0],
            ['1.1.02', null, 0.0, 550000.0],
        ])->and($paymentJournal->source_number)->toBe('BKK-0001'));
    });

    it('barang aset dikapitalisasi ke Aset tetap, bukan belanja modal', function () {
        asSimRole($this->ws, SimRole::GeneralWarehouse, function () {
            $order = SimPurchaseOrder::query()->where('po_number', 'PO-0003')->firstOrFail();
            app(ReceiveGoods::class)->handle($order, [['line_id' => $order->lines()->sole()->id, 'delivered' => 2, 'accepted' => 2]], 'SJ-ALKES-0091 (fiktif)');
        });
        $invoice = asSimRole($this->ws, SimRole::FinanceOfficer, function () {
            $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0003')->firstOrFail();

            return app(RecordSupplierInvoice::class)->handle($order, [
                'supplier_invoice_number' => 'INV-KRD-01', 'invoice_date' => '2027-02-15', 'due_date' => '2027-03-17',
                'lines' => [$order->lines->sole()->id => ['quantity' => 2, 'unit_price' => 1500000]],
            ]);
        });
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitSupplierInvoice::class)->handle($invoice));
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideSupplierInvoice::class)->approve($invoice->refresh()));

        $journal = collect(ldgProposeAndPost($this->ws, JournalSourceType::SupplierInvoice))->sole();

        inWorkspace($this->ws, fn () => expect(ldgLines($journal))->toBe([
            ['1.3.01', null, 3000000.0, 0.0],
            ['2.1.01', null, 0.0, 3000000.0],
        ]));
    });

    it('penetapan penyusutan PSY-2027-01 → Dr Beban penyusutan per pusat biaya / Cr Akumulasi Rp523.750 di akhir bulan', function () {
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));

        $journal = collect(ldgProposeAndPost($this->ws, JournalSourceType::Depreciation))->sole();

        inWorkspace($this->ws, fn () => expect($journal->journal_date->toDateString())->toBe('2027-01-31')
            ->and($journal->period)->toBe('2027-01')
            ->and($journal->source_number)->toBe('PSY-2027-01')
            ->and(collect(ldgLines($journal))->sortBy(fn ($l) => $l[0].$l[1])->values()->all())->toBe([
                ['1.3.02', null, 0.0, 523750.0],
                ['5.2.04', 'PB-01', 20000.0, 0.0],
                ['5.2.04', 'PB-04', 45000.0, 0.0],
                ['5.2.04', 'PB-07', 140000.0, 0.0],
                ['5.2.04', 'PB-08', 62500.0, 0.0],
                ['5.2.04', 'PB-09', 237500.0, 0.0],
                ['5.2.04', 'PB-10', 18750.0, 0.0],
            ]));
    });

    it('penghapusan aset disetujui → Dr Akumulasi + Kerugian (nilai buku) / Cr Aset tetap', function () {
        $printer = inWorkspace($this->ws, fn () => SimAsset::query()->where('name', 'Printer')->sole());
        $disposal = asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(RequestAssetDisposal::class)->handle($printer, AssetDisposalReason::MajorDamage, 'Papan sirkuit rusak, tidak bisa diperbaiki (simulasi)'));
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideAssetDisposal::class)->approve($disposal));

        $journal = collect(ldgProposeAndPost($this->ws, JournalSourceType::AssetDisposal))->sole();

        // Printer Rp2.400.000, disusutkan Rp50.000/bulan selama 36 bulan s.d. Feb 2027 → nilai buku Rp600.000.
        inWorkspace($this->ws, fn () => expect(ldgLines($journal))->toBe([
            ['1.3.02', null, 1800000.0, 0.0],
            ['5.4.02', 'PB-09', 600000.0, 0.0],
            ['1.3.01', null, 0.0, 2400000.0],
        ]));
    });

    it('jenis layanan tanpa akun pendapatan dilewati dan dilaporkan; usulan bisa dihapus lalu diusulkan ulang', function () {
        $bill = ldgFinalBill($this->ws, 'SIM-000002');
        inWorkspace($this->ws, fn () => SimServiceType::query()->where('code', 'LAB-DL')->update(['sim_account_id' => null]));

        // Tagihan riwayat SIM-000014 (tanpa LAB-DL) dan kuitansinya tetap terusul; tagihan baru dilewati.
        $result = ldgPropose($this->ws, period: '2027-02');
        expect(array_map(fn ($journal) => $journal->source_number, $result->created))->toBe(['TG-202702-0001', 'KW-202702-0001', 'KW-202702-0002'])
            ->and($result->problems)->toHaveCount(1)
            ->and($result->problems[0])->toContain($bill->bill_number)->toContain('LAB-DL pada tagihan')->toContain('belum dipasang');

        inWorkspace($this->ws, fn () => SimServiceType::query()->where('code', 'LAB-DL')->update(['sim_account_id' => ldgAccount('4.1.03')->id]));
        $proposal = ldgPropose($this->ws, period: '2027-02')->created[0];

        $deleted = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DeleteJournalProposals::class)->handle([$proposal->id]));
        expect($deleted)->toBe(1)
            ->and(inWorkspace($this->ws, fn () => app(PendingDocuments::class)->list(null, '2027-02')->count()))->toBe(1)
            ->and(ldgPropose($this->ws, period: '2027-02')->created)->toHaveCount(1);
    });
});

describe('jurnal umum', function () {
    it('kasus utilitas: draf → diajukan JU- → disetujui Pemberi Persetujuan → terposting', function () {
        $draft = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, ldgUtilitiesInput()));

        expect($draft->status)->toBe(JournalStatus::Draft)
            ->and($draft->journal_number)->toBeNull()
            ->and($draft->kind)->toBe(JournalKind::General);
        inWorkspace($this->ws, fn () => expect(ldgLines($draft))->toBe([
            ['5.2.02', 'PB-10', 4800000.0, 0.0],
            ['1.1.02', null, 0.0, 4800000.0], // pusat biaya hanya untuk akun pendapatan & beban
        ]));

        $submitted = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitGeneralJournal::class)->handle($draft));
        expect($submitted->journal_number)->toBe('JU-0001')
            ->and($submitted->status)->toBe(JournalStatus::Submitted)
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DecideJournal::class)->approve($submitted)))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(DecideJournal::class)->reject($submitted, '')))->toThrow(BusinessRuleException::class, 'alasan penolakan');

        $approved = asSimRole($this->ws, SimRole::Approver, fn () => app(DecideJournal::class)->approve($submitted));

        expect($approved->status)->toBe(JournalStatus::Posted)
            ->and($approved->decider_sim_role)->toBe(SimRole::Approver->value)
            ->and(Activity::query()->where('event', 'general_journal_approved')->count())->toBe(1);

        inWorkspace($this->ws, function () {
            $row = collect(app(Ledger::class)->trialBalance('2027-01')->rows)->first(fn ($r) => $r->account->code === '5.2.02');
            expect($row->debit)->toBe(4800000.0);
        });
    });

    it('menolak jurnal yang tidak seimbang, satu sisi, atau bertanggal di luar buku', function () {
        $save = fn (array $data) => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, $data));

        expect(fn () => $save(ldgUtilitiesInput(credit: 4500000)))->toThrow(BusinessRuleException::class, 'tidak seimbang')
            ->and(fn () => $save([...ldgUtilitiesInput(), 'lines' => [ldgUtilitiesInput()['lines'][0]]]))->toThrow(BusinessRuleException::class, 'minimal dua baris')
            ->and(fn () => $save([...ldgUtilitiesInput(), 'lines' => [[...ldgUtilitiesInput()['lines'][0], 'credit' => 4800000], ldgUtilitiesInput()['lines'][1]]]))->toThrow(BusinessRuleException::class, 'salah satu sisi')
            ->and(fn () => $save(ldgUtilitiesInput('2026-12-31')))->toThrow(BusinessRuleException::class, 'sebelum tanggal saldo awal')
            ->and(fn () => $save(ldgUtilitiesInput('2027-02-16')))->toThrow(BusinessRuleException::class, 'melewati hari ini')
            ->and(fn () => $save([...ldgUtilitiesInput(), 'description' => '']))->toThrow(BusinessRuleException::class, 'keterangan jurnal')
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(SaveGeneralJournal::class)->handle(null, ldgUtilitiesInput())))->toThrow(AuthorizationException::class);
    });

    it('draf bisa diubah dan dihapus; yang sudah diajukan tidak', function () {
        $draft = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, ldgUtilitiesInput()));
        $draft = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle($draft, ldgUtilitiesInput(debit: 5000000, credit: 5000000)));

        expect((float) $draft->total_debit)->toBe(5000000.0)
            ->and(inWorkspace($this->ws, fn () => $draft->lines()->count()))->toBe(2);

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DeleteGeneralJournal::class)->handle($draft));
        expect(inWorkspace($this->ws, fn () => SimJournal::query()->where('kind', JournalKind::General->value)->count()))->toBe(0);

        $submitted = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitGeneralJournal::class)->handle(app(SaveGeneralJournal::class)->handle(null, ldgUtilitiesInput())));
        expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle($submitted, ldgUtilitiesInput())))->toThrow(BusinessRuleException::class, 'sudah diajukan')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DeleteGeneralJournal::class)->handle($submitted)))->toThrow(BusinessRuleException::class);

        $rejected = asSimRole($this->ws, SimRole::Approver, fn () => app(DecideJournal::class)->reject($submitted, 'Dokumen pendukung belum dilampirkan'));
        expect($rejected->status)->toBe(JournalStatus::Rejected)
            ->and(inWorkspace($this->ws, fn () => app(Ledger::class)->balancesBefore(now()->toImmutable()->addDay())[ldgAccount('5.2.02')->id] ?? 0.0))->toBe(0.0);
    });
});

describe('jurnal balik dan bulan tertutup', function () {
    it('jurnal balik disetujui membalik saldo dan membebaskan dokumen untuk dijurnal ulang', function () {
        $bill = ldgFinalBill($this->ws, 'SIM-000002');
        $original = collect(ldgProposeAndPost($this->ws, JournalSourceType::Bill, [$bill->id]))->sole();

        expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RequestJournalReversal::class)->handle($original, '')))->toThrow(BusinessRuleException::class, 'alasan jurnal balik');

        $reversal = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RequestJournalReversal::class)->handle($original, 'Akun pendapatan laboratorium salah pasang'));

        expect($reversal->kind)->toBe(JournalKind::Reversal)
            ->and($reversal->status)->toBe(JournalStatus::Submitted)
            ->and($reversal->journal_number)->toBe('JU-0002')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RequestJournalReversal::class)->handle($original, 'Pengajuan kedua')))->toThrow(BusinessRuleException::class, 'masih menunggu');
        inWorkspace($this->ws, fn () => expect(ldgLines($reversal)[0])->toBe(['1.2.01', null, 0.0, 190000.0]));

        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideJournal::class)->approve($reversal));

        inWorkspace($this->ws, function () use ($original) {
            $original->refresh();
            $balances = app(Ledger::class)->balancesBefore(now()->toImmutable()->addDay());

            expect($original->reversed_at)->not->toBeNull()
                ->and($original->source_key)->toBeNull()
                ->and($balances[ldgAccount('1.2.01')->id])->toBe(0.0)
                ->and(Ledger::reversible($original))->toBeFalse()
                ->and(app(PendingDocuments::class)->list(JournalSourceType::Bill)->pluck('id')->all())->toContain($original->source_id);
        });

        expect(ldgPropose($this->ws, keys: ["bill:{$bill->id}"])->created)->toHaveCount(1)
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RequestJournalReversal::class)->handle($reversal->refresh(), 'Membalik jurnal balik')))->toThrow(BusinessRuleException::class, 'tidak bisa dibalik')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RequestJournalReversal::class)->handle(SimJournal::query()->where('kind', 'opening')->sole(), 'Membalik saldo awal')))->toThrow(BusinessRuleException::class, 'tidak bisa dibalik');
    });

    it('dokumen dari bulan tertutup dijurnal pada awal bulan terbuka berikutnya dan ditandai terlambat', function () {
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));
        inWorkspace($this->ws, fn () => SimAccountingPeriod::query()->create(['period' => '2027-01', 'status' => AccountingPeriodStatus::Closed, 'closed_at' => now()]));

        $journal = collect(ldgProposeAndPost($this->ws, JournalSourceType::Depreciation))->sole();

        expect($journal->journal_date->toDateString())->toBe('2027-02-01')
            ->and($journal->period)->toBe('2027-02')
            ->and($journal->is_late)->toBeTrue()
            ->and($journal->source_date->toDateString())->toBe('2027-01-31')
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveGeneralJournal::class)->handle(null, ldgUtilitiesInput())))->toThrow(BusinessRuleException::class, 'sudah ditutup');
    });
});

describe('buku besar dan neraca saldo', function () {
    it('neraca saldo seimbang; saldo awal masuk kolom saldo awal; buku besar menghitung saldo berjalan', function () {
        $bill = ldgFinalBill($this->ws, 'SIM-000002');
        asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 190000));
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));
        $result = ldgPropose($this->ws);
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostJournals::class)->handle(array_map(fn ($j) => $j->id, $result->created)));
        $general = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitGeneralJournal::class)->handle(app(SaveGeneralJournal::class)->handle(null, ldgUtilitiesInput())));
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideJournal::class)->approve($general));

        inWorkspace($this->ws, function () {
            $ledger = app(Ledger::class);
            $january = $ledger->trialBalance('2027-01');
            $february = $ledger->trialBalance('2027-02');
            $cashRow = collect($february->rows)->first(fn ($row) => $row->account->code === '1.1.01');
            $bankJan = collect($january->rows)->first(fn ($row) => $row->account->code === '1.1.02');

            expect($january->isBalanced())->toBeTrue()
                ->and($february->isBalanced())->toBeTrue()
                ->and($january->totalOpeningDebit())->toBe(508660000.0)
                ->and($january->totalOpeningDebit())->toBe($january->totalOpeningCredit())
                ->and($bankJan->opening)->toBe(450000000.0)
                ->and($bankJan->credit)->toBe(4800000.0)
                ->and($bankJan->closing())->toBe(445200000.0)
                ->and($cashRow->opening)->toBe(25000000.0)
                // 190.000 tagihan baru + 2 × 100.000 kuitansi ganda riwayat SIM-000014.
                ->and($cashRow->debit)->toBe(390000.0)
                ->and($cashRow->closingNormal())->toBe(25390000.0)
                // Saldo akhir Januari = saldo awal Februari.
                ->and(collect($february->rows)->first(fn ($row) => $row->account->code === '1.3.02')->opening)->toBe(-16563750.0);

            // Piutang pasien: tagihan 100.000 + 190.000, dibayar 390.000 → bersaldo kredit 100.000 (jebakan
            // pembayaran ganda terlihat di buku besar).
            $book = $ledger->accountLedger(ldgAccount('1.2.01'), '2027-02');
            expect($book->opening)->toBe(0.0)
                ->and(count($book->rows))->toBe(5)
                ->and($book->totalDebit())->toBe(290000.0)
                ->and($book->totalCredit())->toBe(390000.0)
                ->and($book->closing())->toBe(-100000.0)
                ->and($book->rows[4]->balance)->toBe(-100000.0);

            $byCenter = $ledger->accountLedger(ldgAccount('5.2.04'), '2027-01', SimCostCenter::query()->where('code', 'PB-09')->sole());
            expect($byCenter->totalDebit())->toBe(237500.0);
        });
    });

    it('paket Data Sebulan: semua dokumen bisa diusulkan & diposting, neraca saldo tiap bulan seimbang', function () {
        $ws = monthWorkspace('M');
        $result = ldgPropose($ws);

        expect($result->problems)->toBe([])
            ->and(count($result->created))->toBeGreaterThan(100);

        asSimRole($ws, SimRole::FinanceOfficer, fn () => app(PostJournals::class)->handle(array_map(fn ($j) => $j->id, $result->created)));

        inWorkspace($ws, function () {
            $periods = new AccountingPeriods;

            expect(app(PendingDocuments::class)->list())->toBeEmpty();
            foreach ($periods->months() as $month) {
                expect(app(Ledger::class)->trialBalance($month)->isBalanced())->toBeTrue();
            }
        });
    });
});

describe('pemetaan dan izin', function () {
    it('pemetaan hanya menerima akun berjenis sesuai dan berlaku untuk usulan berikutnya', function () {
        $pettyCash = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveAccount::class)->handle(['code' => '1.1.03', 'name' => 'Kas kecil (uji)', 'type' => 'cash']));

        expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveJournalMapping::class)->handle(JournalAccountKey::Cash, ldgAccount('1.2.01'))))
            ->toThrow(BusinessRuleException::class, 'harus memakai akun berjenis Kas & bank')
            ->and(fn () => asSimRole($this->ws, SimRole::Cashier, fn () => app(SaveJournalMapping::class)->handle(JournalAccountKey::Cash, $pettyCash)))->toThrow(AuthorizationException::class);

        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveJournalMapping::class)->handle(JournalAccountKey::Cash, $pettyCash));
        $bill = ldgFinalBill($this->ws, 'SIM-000002');

        $payment = asSimRole($this->ws, SimRole::Cashier, fn () => app(RecordPayment::class)->handle($bill, PaymentMethod::Cash, 190000));

        $journal = collect(ldgProposeAndPost($this->ws, JournalSourceType::Payment, [$payment->id]))->sole();
        inWorkspace($this->ws, fn () => expect(ldgLines($journal)[0][0])->toBe('1.1.03'));
    });

    it('hanya Bagian Keuangan yang mengusulkan & memposting; Pemberi Persetujuan & Bagian Keuangan melihat buku besar', function () {
        ldgFinalBill($this->ws, 'SIM-000002');

        expect(fn () => asSimRole($this->ws, SimRole::Cashier, fn () => app(ProposeJournals::class)->handle()))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(ProposeJournals::class)->handle()))->toThrow(AuthorizationException::class);

        $proposal = ldgPropose($this->ws)->created[0];
        expect(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(PostJournals::class)->handle([$proposal->id])))->toThrow(AuthorizationException::class);

        $can = fn (SimRole $role, SimAbility $ability) => asSimRole($this->ws, $role, fn () => app(SimGate::class)->allows($ability));
        expect($can(SimRole::FinanceOfficer, SimAbility::ViewLedger))->toBeTrue()
            ->and($can(SimRole::Approver, SimAbility::ViewLedger))->toBeTrue()
            ->and($can(SimRole::Cashier, SimAbility::ViewLedger))->toBeFalse()
            ->and($can(SimRole::Executive, SimAbility::ViewLedger))->toBeFalse()
            ->and($can(SimRole::Approver, SimAbility::ApproveJournals))->toBeTrue()
            ->and($can(SimRole::FinanceOfficer, SimAbility::ApproveJournals))->toBeFalse();
    });

    it('barang tanpa akun belanja menghentikan usulan tagihan pemasoknya', function () {
        inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'UMM-001')->update(['sim_account_id' => null]));
        $invoice = inWorkspace($this->ws, fn () => collect(app(IncomingSupplierInvoices::class)->all($this->ws))->firstWhere('number', 'TATS-0092'));
        asSimRole($this->ws, SimRole::GeneralWarehouse, function () {
            $order = SimPurchaseOrder::query()->with('lines')->where('po_number', 'PO-0002')->firstOrFail();
            app(ReceiveGoods::class)->handle($order, [['line_id' => $order->lines->sole()->id, 'delivered' => 10, 'accepted' => 10, 'batch_number' => 'TRM-UMM-001', 'expires_on' => '2028-01-31']]);
        });
        $recorded = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RecordSupplierInvoice::class)->handle($invoice->order, [
            'supplier_invoice_number' => $invoice->number, 'invoice_date' => $invoice->date->toDateString(), 'due_date' => $invoice->dueDate->toDateString(), 'lines' => $invoice->formLines(),
        ]));
        asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitSupplierInvoice::class)->handle($recorded));
        asSimRole($this->ws, SimRole::Approver, fn () => app(DecideSupplierInvoice::class)->approve($recorded->refresh()));

        $result = ldgPropose($this->ws, JournalSourceType::SupplierInvoice);
        expect($result->created)->toBe([])
            ->and($result->problems[0])->toContain('UMM-001 pada tagihan')->toContain('belum dipasang ke akun belanja');
    });
});
