<?php

use App\Actions\Simulation\Finance\DecideBudget;
use App\Actions\Simulation\Finance\DecideSupplierInvoice;
use App\Actions\Simulation\Finance\LinkFinanceCodes;
use App\Actions\Simulation\Finance\PaySupplierInvoice;
use App\Actions\Simulation\Finance\RecordSupplierInvoice;
use App\Actions\Simulation\Finance\ReturnSupplierInvoice;
use App\Actions\Simulation\Finance\SaveAccount;
use App\Actions\Simulation\Finance\SaveBudget;
use App\Actions\Simulation\Finance\SubmitBudget;
use App\Actions\Simulation\Finance\SubmitSupplierInvoice;
use App\Actions\Simulation\Logistics\ClosePurchaseOrder;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Enums\BudgetStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Finance\BudgetReport;
use App\Simulation\Finance\BudgetSummary;
use App\Simulation\Finance\IncomingSupplierInvoice;
use App\Simulation\Finance\IncomingSupplierInvoices;
use App\Simulation\Finance\InvoiceMatcher;
use App\Simulation\Finance\SupplierPayables;
use App\Simulation\SimGate;
use App\Simulation\SimWorkspaceSeeder;
use App\Simulation\WorkspaceData;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05B lanjutan inti (langkah 16-2): akun & pusat biaya + pemasangan, rencana anggaran
 * (pagu, komitmen pesanan, realisasi, sisa), tagihan pemasok (pencocokan C-1–C-3, persetujuan,
 * pembayaran BKK-, utang & jatuh tempo). Rancangan: docs/erd/12-u05b-keuangan-lanjutan.md.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function finSummary(SimWorkspace $ws, int $year = 2027): BudgetSummary
{
    return inWorkspace($ws, fn () => app(BudgetReport::class)->forYear($year));
}

function finIncoming(SimWorkspace $ws, string $number): IncomingSupplierInvoice
{
    return inWorkspace($ws, fn () => collect(app(IncomingSupplierInvoices::class)->all($ws))->firstWhere('number', $number));
}

/** Catat tagihan masuk tiruan persis seperti tertulis di paket data. */
function finRecordIncoming(SimWorkspace $ws, string $number): SimSupplierInvoice
{
    $incoming = finIncoming($ws, $number);

    return asSimRole($ws, SimRole::FinanceOfficer, fn () => app(RecordSupplierInvoice::class)->handle($incoming->order, [
        'supplier_invoice_number' => $incoming->number,
        'invoice_date' => $incoming->date->toDateString(),
        'due_date' => $incoming->dueDate->toDateString(),
        'lines' => $incoming->formLines(),
    ]));
}

function finReceive(SimWorkspace $ws, string $po, string $item, int $quantity, SimRole $role = SimRole::PharmacyWarehouse): void
{
    asSimRole($ws, $role, function () use ($po, $item, $quantity) {
        $order = SimPurchaseOrder::query()->with('lines')->where('po_number', $po)->firstOrFail();
        $line = $order->lines->firstWhere('sim_item_id', SimItem::query()->where('code', $item)->value('id'));

        app(ReceiveGoods::class)->handle($order, [['line_id' => $line->id, 'delivered' => $quantity, 'accepted' => $quantity, 'batch_number' => 'TRM-'.$item, 'expires_on' => '2028-01-31']]);
    });
}

function finMatch(SimWorkspace $ws, SimSupplierInvoice $invoice): array
{
    return inWorkspace($ws, function () use ($invoice) {
        $match = app(InvoiceMatcher::class)->match($invoice->fresh());

        return ['matched' => $match->isMatched(), 'problems' => $match->problems()];
    });
}

/** @return array<string, mixed> */
function finBudgetInput(string $centerCode, string $accountCode, float $volume = 2, float $price = 750000, int $year = 2027): array
{
    return [
        'sim_cost_center_id' => SimCostCenter::query()->where('code', $centerCode)->value('id'),
        'fiscal_year' => $year,
        'lines' => [[
            'sim_account_id' => SimAccount::query()->where('code', $accountCode)->value('id'),
            'description' => 'Belanja tambahan (uji)',
            'volume' => $volume,
            'unit' => 'paket',
            'unit_price' => $price,
            'funding_source' => 'service_revenue',
        ]],
    ];
}

test('paket data menyiapkan akun, pusat biaya, pemasangan, dan anggaran disetujui', function () {
    inWorkspace($this->ws, function () {
        expect(SimAccount::query()->count())->toBe(26) // 20 akun Tahap 2 + 6 akun jurnal Tahap 3 (rancangan 20)
            ->and(SimCostCenter::query()->count())->toBe(12)
            ->and(SimCostCenter::query()->where('code', 'PB-07')->first()->name)->toBe('Instalasi Farmasi')
            ->and(SimCostCenter::query()->where('code', 'PB-05')->first()->serviceUnit->code)->toBe('LAB');

        $lab = SimServiceType::query()->where('code', 'LAB-DL')->first();
        expect($lab->account->code)->toBe('4.1.03')
            ->and($lab->costCenter->code)->toBe('PB-05')
            ->and(SimServiceType::query()->where('code', 'REG')->first()->sim_cost_center_id)->toBeNull()
            ->and(SimItem::query()->where('code', 'BHP-001')->first()->account->code)->toBe('5.1.02')
            ->and(SimItem::query()->where('code', 'FRM-001')->first()->account->code)->toBe('5.1.01')
            ->and(SimItem::query()->where('code', 'UMM-001')->first()->account->code)->toBe('5.1.03')
            ->and(SimStockLocation::query()->where('code', 'GF')->first()->costCenter->code)->toBe('PB-07')
            ->and(SimStockLocation::query()->where('code', 'GU')->first()->costCenter->code)->toBe('PB-10')
            ->and(SimStockLocation::query()->where('code', 'KRT')->first()->sim_cost_center_id)->toBeNull();

        $budgets = SimBudget::query()->with(['lines', 'costCenter'])->orderBy('budget_number')->get();
        expect($budgets->pluck('budget_number')->all())->toBe(['ANG-0001', 'ANG-0002'])
            ->and($budgets->every(fn (SimBudget $b) => $b->status === BudgetStatus::Approved && $b->fiscal_year === 2027))->toBeTrue()
            ->and($budgets[0]->costCenter->code)->toBe('PB-07')
            ->and($budgets[0]->total())->toBe(30000000.0)
            ->and($budgets[1]->costCenter->code)->toBe('PB-10')
            ->and($budgets[1]->total())->toBe(12200000.0); // 7.200.000 belanja barang umum + 5.000.000 belanja modal (Tahap 3)
    });
});

test('ringkasan awal: pesanan gudang langsung menjadi komitmen anggaran pusat biaya gudang', function () {
    $summary = finSummary($this->ws);
    $bmhp = $summary->row('PB-07', '5.1.02');
    $general = $summary->row('PB-10', '5.1.03');
    $drugs = $summary->row('PB-07', '5.1.01');

    expect($bmhp->ceiling)->toBe(12000000.0)
        ->and($bmhp->commitment)->toBe(930000.0)
        ->and($bmhp->realization)->toBe(0.0)
        ->and($bmhp->remaining())->toBe(11070000.0)
        ->and($bmhp->orderNumbers)->toBe(['PO-0001'])
        ->and($bmhp->budgetNumbers)->toBe(['ANG-0001'])
        ->and($general->ceiling)->toBe(7200000.0)
        ->and($general->commitment)->toBe(550000.0)
        ->and($general->orderNumbers)->toBe(['PO-0002'])
        ->and($drugs->ceiling)->toBe(18000000.0)
        ->and($drugs->commitment)->toBe(0.0)
        ->and($summary->row('PB-10', '5.3.01')->commitment)->toBe(3000000.0) // PO-0003 kursi roda (aset, Tahap 3)
        ->and($summary->ceiling())->toBe(42200000.0)
        ->and($summary->commitment())->toBe(4480000.0)
        ->and($summary->remaining())->toBe(37720000.0)
        ->and(finSummary($this->ws, 2026)->rows)->toBe([])
        ->and(inWorkspace($this->ws, fn () => app(BudgetReport::class)->years()))->toBe([2027]);
});

test('usulan anggaran: jumlah = volume × harga, pagu hanya dari yang disetujui, disetujui tidak bisa diubah', function () {
    $budget = asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-07', '5.1.02', 2.5, 400000)));

    expect($budget->budget_number)->toBe('ANG-0003')
        ->and($budget->status)->toBe(BudgetStatus::Draft)
        ->and($budget->proposer_sim_role)->toBe('requesting_unit')
        ->and((float) $budget->lines->first()->amount)->toBe(1000000.0)
        ->and(finSummary($this->ws)->row('PB-07', '5.1.02')->ceiling)->toBe(12000000.0);

    // Draf masih boleh diubah; baris diganti seluruhnya.
    $budget = asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-07', '5.1.02', 2, 750000), $budget));
    expect($budget->lines)->toHaveCount(1)->and($budget->total())->toBe(1500000.0);

    asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SubmitBudget::class)->handle($budget));

    expect(fn () => asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(DecideBudget::class)->approve($budget)))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DecideBudget::class)->approve($budget)))
        ->toThrow(AuthorizationException::class)
        ->and(finSummary($this->ws)->row('PB-07', '5.1.02')->ceiling)->toBe(12000000.0);

    asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBudget::class)->approve($budget, 'Disetujui untuk kebutuhan tambahan'));

    $row = finSummary($this->ws)->row('PB-07', '5.1.02');
    expect($row->ceiling)->toBe(13500000.0)
        ->and($row->budgetNumbers)->toBe(['ANG-0001', 'ANG-0003'])
        ->and(fn () => asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-07', '5.1.02'), $budget->fresh())))
        ->toThrow(BusinessRuleException::class, 'tidak bisa diubah lagi')
        ->and(fn () => asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SaveBudget::class)->delete($budget->fresh())))
        ->toThrow(BusinessRuleException::class, 'Hanya draf');

    expect(Activity::query()->where('log_name', 'sim')->where('event', 'budget_approved')->first()->properties['sim_role'])->toBe('approver');
});

test('usulan anggaran ditolak wajib beralasan dan tidak menambah pagu; akun harus akun belanja', function () {
    $budget = asSimRole($this->ws, SimRole::FinanceOfficer, function () {
        $budget = app(SaveBudget::class)->handle(finBudgetInput('PB-10', '5.1.03'));

        return app(SubmitBudget::class)->handle($budget);
    });

    expect(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBudget::class)->reject($budget, 'no')))
        ->toThrow(BusinessRuleException::class, 'alasan penolakan');

    asSimRole($this->ws, SimRole::Approver, fn () => app(DecideBudget::class)->reject($budget, 'Volume belum didukung data pemakaian'));

    expect($budget->fresh()->status)->toBe(BudgetStatus::Rejected)
        ->and(finSummary($this->ws)->row('PB-10', '5.1.03')->ceiling)->toBe(7200000.0)
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-10', '4.1.01'))))
        ->toThrow(BusinessRuleException::class, 'akun belanja')
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-10', '5.1.03', 0))))
        ->toThrow(BusinessRuleException::class, 'volume')
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-10', '5.1.03', year: 2030))))
        ->toThrow(BusinessRuleException::class, 'Tahun anggaran');

    // Draf yang belum diajukan boleh dihapus.
    $draft = asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-01', '5.1.02')));
    asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(SaveBudget::class)->delete($draft));
    expect(inWorkspace($this->ws, fn () => SimBudget::query()->whereKey($draft->id)->exists()))->toBeFalse();
});

test('jebakan invoice_price_mismatch: tagihan kasa Rp8.000 tidak cocok, tidak bisa diajukan, lalu dikembalikan', function () {
    $incoming = finIncoming($this->ws, 'ANF/INV/0417');
    expect($incoming->order->po_number)->toBe('PO-0001')
        ->and($incoming->total())->toBe(980000.0)
        ->and($incoming->dueDate->toDateString())->toBe('2027-03-16')
        ->and($incoming->isRecorded())->toBeFalse();

    $invoice = finRecordIncoming($this->ws, 'ANF/INV/0417');
    expect($invoice->invoice_number)->toBe('TPM-0001')
        ->and($invoice->status)->toBe(SupplierInvoiceStatus::Recorded)
        ->and((float) $invoice->total_amount)->toBe(980000.0)
        ->and($invoice->sim_supplier_id)->toBe($incoming->supplier->id);

    // Sebelum barang diterima: harga kasa salah (C-1) dan jumlah melebihi penerimaan (C-2).
    $match = finMatch($this->ws, $invoice);
    expect($match['matched'])->toBeFalse()
        ->and(collect($match['problems'])->filter(fn ($p) => str_starts_with($p, 'C-1'))->values()->all())
        ->toBe(['C-1 Harga Kasa steril 16×16 cm: ditagih Rp8.000, harga pesanan Rp7.500.'])
        ->and(collect($match['problems'])->filter(fn ($p) => str_starts_with($p, 'C-2')))->toHaveCount(2);

    // Setelah kasa dan spuit diterima, yang tersisa hanya selisih harga.
    finReceive($this->ws, 'PO-0001', 'BHP-001', 100);
    finReceive($this->ws, 'PO-0001', 'BHP-002', 100);
    $match = finMatch($this->ws, $invoice);
    expect($match['matched'])->toBeFalse()
        ->and($match['problems'])->toBe(['C-1 Harga Kasa steril 16×16 cm: ditagih Rp8.000, harga pesanan Rp7.500.'])
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitSupplierInvoice::class)->handle($invoice)))
        ->toThrow(BusinessRuleException::class, 'dikembalikan ke pemasok');

    expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(ReturnSupplierInvoice::class)->handle($invoice, '')))
        ->toThrow(BusinessRuleException::class, 'alasan pengembalian');

    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(ReturnSupplierInvoice::class)->handle($invoice, 'Harga kasa tidak sesuai pesanan PO-0001'));

    expect($invoice->fresh()->status)->toBe(SupplierInvoiceStatus::Returned)
        ->and(inWorkspace($this->ws, fn () => app(SupplierPayables::class)->totals()['count']))->toBe(0)
        ->and(finIncoming($this->ws, 'ANF/INV/0417')->recorded->status)->toBe(SupplierInvoiceStatus::Returned)
        // Komitmen tetap: pesanan belum dibayar.
        ->and(finSummary($this->ws)->row('PB-07', '5.1.02')->commitment)->toBe(930000.0);

    // Tagihan perbaikan dari pemasok dicatat sebagai tagihan baru dan cocok.
    $fixed = asSimRole($this->ws, SimRole::FinanceOfficer, function () use ($incoming) {
        $lines = $incoming->formLines();
        $lines[array_key_first($lines)]['unit_price'] = 7500;

        return app(RecordSupplierInvoice::class)->handle($incoming->order, [
            'supplier_invoice_number' => 'ANF/INV/0417-R',
            'invoice_date' => '2027-02-15',
            'due_date' => '2027-03-17',
            'lines' => $lines,
        ]);
    });

    expect(finMatch($this->ws, $fixed)['matched'])->toBeTrue()
        ->and((float) $fixed->total_amount)->toBe(930000.0);
});

test('tagihan cocok: ajukan → setujui → bayar BKK-0001, komitmen berpindah menjadi realisasi', function () {
    // Sebelum barang diterima, tagihan belum cocok (C-2) sehingga tidak bisa diajukan.
    $invoice = finRecordIncoming($this->ws, 'TATS-0092');
    expect(finMatch($this->ws, $invoice)['problems'])
        ->toBe(['C-2 Jumlah Kertas HVS A4 70 gram: ditagih 10, yang sudah diterima 0 (paling banyak 0).']);

    finReceive($this->ws, 'PO-0002', 'UMM-001', 10, SimRole::GeneralWarehouse);
    expect(finMatch($this->ws, $invoice)['matched'])->toBeTrue()
        ->and(inWorkspace($this->ws, fn () => app(SupplierPayables::class)->totals()))
        ->toBe(['count' => 1, 'amount' => 550000.0, 'overdue_count' => 0, 'overdue_amount' => 0.0]);

    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitSupplierInvoice::class)->handle($invoice));

    expect(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(DecideSupplierInvoice::class)->approve($invoice)))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PaySupplierInvoice::class)->handle($invoice, SupplierPaymentMethod::Transfer)))
        ->toThrow(BusinessRuleException::class, 'sudah disetujui');

    asSimRole($this->ws, SimRole::Approver, fn () => app(DecideSupplierInvoice::class)->approve($invoice));

    $payment = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PaySupplierInvoice::class)->handle($invoice, SupplierPaymentMethod::Transfer, 'TRF-SIM-0001'));

    expect($payment->payment_number)->toBe('BKK-0001')
        ->and((float) $payment->amount)->toBe(550000.0)
        ->and($payment->reference)->toBe('TRF-SIM-0001')
        ->and($invoice->fresh()->status)->toBe(SupplierInvoiceStatus::Paid)
        ->and(inWorkspace($this->ws, fn () => app(SupplierPayables::class)->totals()['count']))->toBe(0)
        ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PaySupplierInvoice::class)->handle($invoice, SupplierPaymentMethod::Cash)))
        ->toThrow(BusinessRuleException::class);

    $row = finSummary($this->ws)->row('PB-10', '5.1.03');
    expect($row->commitment)->toBe(0.0)
        ->and($row->realization)->toBe(550000.0)
        ->and($row->paymentNumbers)->toBe(['BKK-0001'])
        ->and($row->orderNumbers)->toBe([])
        ->and($row->remaining())->toBe(6650000.0);

    expect(Activity::query()->where('log_name', 'sim')->whereIn('event', ['supplier_invoice_recorded', 'supplier_invoice_submitted', 'supplier_invoice_approved', 'supplier_invoice_paid'])->count())->toBe(4);
});

test('penolakan pembayaran mengembalikan tagihan ke Bagian Keuangan', function () {
    finReceive($this->ws, 'PO-0002', 'UMM-001', 10, SimRole::GeneralWarehouse);
    $invoice = finRecordIncoming($this->ws, 'TATS-0092');
    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SubmitSupplierInvoice::class)->handle($invoice));

    asSimRole($this->ws, SimRole::Approver, fn () => app(DecideSupplierInvoice::class)->reject($invoice, 'Lampirkan faktur asli dulu (simulasi)'));

    expect($invoice->fresh()->status)->toBe(SupplierInvoiceStatus::Recorded)
        ->and($invoice->fresh()->decision_note)->toBe('Lampirkan faktur asli dulu (simulasi)');
});

test('C-2: jumlah yang sudah ditagih di tagihan lain tidak boleh ditagih lagi; nomor tagihan yang sama ditolak', function () {
    finReceive($this->ws, 'PO-0002', 'UMM-001', 10, SimRole::GeneralWarehouse);
    $first = finRecordIncoming($this->ws, 'TATS-0092');

    expect(fn () => finRecordIncoming($this->ws, 'TATS-0092'))->toThrow(BusinessRuleException::class, 'sudah dicatat sebagai TPM-0001');

    $second = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(RecordSupplierInvoice::class)->handle($first->order, [
        'supplier_invoice_number' => 'TATS-0093',
        'invoice_date' => '2027-02-15',
        'due_date' => '2027-03-15',
        'lines' => [$first->lines()->value('sim_purchase_order_line_id') => ['quantity' => 4, 'unit_price' => 55000]],
    ]));

    expect(finMatch($this->ws, $second)['problems'])
        ->toBe(['C-2 Jumlah Kertas HVS A4 70 gram: ditagih 4, yang sudah diterima 10 dan 10 sudah ditagih di tagihan lain (paling banyak 0).'])
        ->and(finMatch($this->ws, $first)['matched'])->toBeFalse();

    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(ReturnSupplierInvoice::class)->handle($second, 'Tagihan ganda untuk barang yang sama'));

    expect(finMatch($this->ws, $first)['matched'])->toBeTrue();
});

test('pesanan ditutup hanya menghitung jumlah yang diterima sebagai komitmen', function () {
    finReceive($this->ws, 'PO-0001', 'BHP-001', 100);

    asSimRole($this->ws, SimRole::Procurement, fn () => app(ClosePurchaseOrder::class)->handle(
        SimPurchaseOrder::query()->where('po_number', 'PO-0001')->firstOrFail(), 'Spuit tidak tersedia di pemasok'));

    $row = finSummary($this->ws)->row('PB-07', '5.1.02');
    expect($row->commitment)->toBe(750000.0)
        ->and($row->remaining())->toBe(11250000.0);
});

test('utang lewat jatuh tempo ditandai', function () {
    finRecordIncoming($this->ws, 'TATS-0092');

    $this->travelTo(now()->setDate(2027, 3, 20));

    expect(inWorkspace($this->ws, fn () => app(SupplierPayables::class)->totals()))
        ->toBe(['count' => 1, 'amount' => 550000.0, 'overdue_count' => 1, 'overdue_amount' => 550000.0]);
});

test('akun dan pusat biaya: kode unik, jenis akun terpakai tidak bisa diganti, pemasangan sesuai jenis', function () {
    asSimRole($this->ws, SimRole::FinanceOfficer, function () {
        $account = app(SaveAccount::class)->handle(['code' => '5.2.09', 'name' => 'Beban sewa (uji)', 'type' => 'expense']);
        expect($account->type->value)->toBe('expense')
            ->and(fn () => app(SaveAccount::class)->handle(['code' => '5.2.09', 'name' => 'Ganda', 'type' => 'expense']))
            ->toThrow(BusinessRuleException::class, 'sudah dipakai');

        $used = SimAccount::query()->where('code', '5.1.02')->first();
        expect(fn () => app(SaveAccount::class)->handle(['code' => '5.1.02', 'name' => 'Belanja BMHP', 'type' => 'revenue'], $used))
            ->toThrow(BusinessRuleException::class, 'tidak bisa diganti');

        $type = SimServiceType::query()->where('code', 'REG')->first();
        expect(fn () => app(LinkFinanceCodes::class)->serviceType($type, $used, null))
            ->toThrow(BusinessRuleException::class, 'akun pendapatan')
            ->and(fn () => app(LinkFinanceCodes::class)->location(SimStockLocation::query()->where('code', 'KRT')->first(), SimCostCenter::query()->first()))
            ->toThrow(BusinessRuleException::class, 'tidak dipasang');

        $item = app(LinkFinanceCodes::class)->item(SimItem::query()->where('code', 'UMM-003')->first(), $account);
        expect($item->fresh()->account->code)->toBe('5.2.09');
    });

    expect(fn () => asSimRole($this->ws, SimRole::Procurement, fn () => app(SaveAccount::class)->handle(['code' => '9.9.99', 'name' => 'Uji', 'type' => 'expense'])))
        ->toThrow(AuthorizationException::class);
});

test('hak akses keuangan lanjutan per peran simulasi dan dosen', function () {
    expect(SimRole::RequestingUnit->can(SimAbility::ProposeBudget))->toBeTrue()
        ->and(SimRole::RequestingUnit->can(SimAbility::ManageSupplierInvoices))->toBeFalse()
        ->and(SimRole::RequestingUnit->can(SimAbility::ManageFinanceSetup))->toBeFalse()
        ->and(SimRole::RequestingUnit->can(SimAbility::ApproveFinance))->toBeFalse()
        ->and(SimRole::Procurement->can(SimAbility::ViewFinance))->toBeTrue()
        ->and(SimRole::Procurement->can(SimAbility::ProposeBudget))->toBeFalse()
        ->and(SimRole::Procurement->can(SimAbility::ManageSupplierInvoices))->toBeFalse()
        ->and(SimRole::FinanceOfficer->can(SimAbility::ApproveFinance))->toBeFalse()
        ->and(SimRole::Approver->can(SimAbility::ApproveFinance))->toBeTrue()
        ->and(SimRole::Approver->can(SimAbility::ApprovePaymentCorrection))->toBeTrue()
        ->and(SimRole::Executive->can(SimAbility::ApprovePaymentCorrection))->toBeTrue()
        ->and(SimRole::Executive->can(SimAbility::ViewFinance))->toBeFalse();

    foreach ([SimRole::FrontDesk, SimRole::Cashier, SimRole::MedicalRecords, SimRole::DataOperator, SimRole::Analyst] as $role) {
        expect($role->can(SimAbility::ViewFinance))->toBeFalse("{$role->value} tidak membuka menu keuangan lanjutan");
    }

    app(CurrentWorkspace::class)->run($this->ws, function () {
        $gate = app(SimGate::class);

        expect($gate->allows(SimAbility::ViewFinance))->toBeTrue()
            ->and($gate->allows(SimAbility::ProposeBudget))->toBeFalse()
            ->and($gate->allows(SimAbility::ApproveFinance))->toBeFalse();
    }, supervisor: true);
});

test('reset memulihkan akun, pemasangan, dan anggaran awal; workspace lain terisolasi', function () {
    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveBudget::class)->handle(finBudgetInput('PB-10', '5.1.03')));
    finRecordIncoming($this->ws, 'TATS-0092');
    asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(LinkFinanceCodes::class)->location(SimStockLocation::query()->where('code', 'GF')->first(), null));

    $other = seededWorkspace('B');
    expect(inWorkspace($other, fn () => [SimSupplierInvoice::query()->count(), SimBudget::query()->count()]))->toBe([0, 2]);

    app(WorkspaceData::class)->wipe($this->ws);
    app(SimWorkspaceSeeder::class)->seed($this->ws->refresh(), rsuDataset());

    inWorkspace($this->ws, function () {
        expect(SimBudget::query()->orderBy('budget_number')->pluck('budget_number')->all())->toBe(['ANG-0001', 'ANG-0002'])
            ->and(SimSupplierInvoice::query()->count())->toBe(0)
            ->and(SimAccount::query()->count())->toBe(26)
            ->and(SimStockLocation::query()->where('code', 'GF')->first()->costCenter->code)->toBe('PB-07');
    });

    expect(finSummary($this->ws)->row('PB-07', '5.1.02')->commitment)->toBe(930000.0);
});

test('sesi awal Januari: anggaran juga dibuat untuk tahun pesanan awal di bulan Desember', function () {
    $this->travelTo(now()->setDate(2027, 1, 2)->setTime(7, 0));
    $ws = seededWorkspace('C');

    inWorkspace($ws, function () {
        expect(SimBudget::query()->orderBy('budget_number')->get()->map(fn (SimBudget $b) => $b->budget_number.':'.$b->fiscal_year)->all())
            ->toBe(['ANG-0001:2027', 'ANG-0002:2027', 'ANG-0003:2026', 'ANG-0004:2026']);
    });

    expect(finSummary($ws, 2026)->row('PB-07', '5.1.02')->commitment)->toBe(930000.0)
        ->and(finSummary($ws, 2027)->row('PB-07', '5.1.02')->commitment)->toBe(0.0)
        ->and(inWorkspace($ws, fn () => app(BudgetReport::class)->years()))->toBe([2027, 2026]);
});
