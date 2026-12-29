<?php

namespace App\Simulation\Ledger\Statements;

use App\Enums\BillAdjustmentStatus;
use App\Enums\ClaimResult;
use App\Enums\JournalAccountKey;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\PaymentMethod;
use App\Enums\SupplierInvoiceStatus;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimDepreciationRun;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimPayroll;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierPayment;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\PendingDocuments;
use App\Simulation\Ledger\SourceDocument;
use App\Simulation\Ledger\SourceRegistry;
use App\Simulation\Logistics\DepreciationSchedule;
use Carbon\CarbonImmutable;

/**
 * Pemeriksaan sebelum laporan keuangan bulanan ditetapkan (rancangan 20 bagian D): LK-1, LK-2, LK-3, LK-8 memblokir;
 * LK-4 sampai LK-7 peringatan yang wajib diberi catatan. Angka buku besar dibandingkan dengan register di modul asal
 * (kasir, klaim, utang pemasok, register aset) per akhir bulan.
 */
final class StatementChecks
{
    private const MAX_DETAILS = 15;

    public function __construct(private SourceRegistry $sources) {}

    /**
     * @return list<FinanceCheck>
     */
    public function for(StatementSet $set): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $set->period)->startOfMonth();
        $end = $start->addMonthNoOverflow(); // eksklusif
        $closing = collect((array) ($set->trialBalance['rows'] ?? []))->keyBy('code');
        $accounts = new JournalAccounts;
        $balance = fn (JournalAccountKey $key): float => round((float) ($closing->get($accounts->account($key)->code)['closing'] ?? 0), 2);

        return [
            $this->trialBalanced($set),
            $this->unjournaled($set->period, $start, $end),
            $this->pendingGeneral($set->period),
            $this->cash($set, $start, $end),
            $this->receivables($balance(JournalAccountKey::PatientReceivable), $balance(JournalAccountKey::PayerReceivable), $end),
            $this->payables(round(-$balance(JournalAccountKey::SupplierPayable), 2), $end),
            $this->assets($balance(JournalAccountKey::FixedAsset), round(-$balance(JournalAccountKey::AccumulatedDepreciation), 2), $start, $end),
            $this->balanceSheet($set),
        ];
    }

    private function trialBalanced(StatementSet $set): FinanceCheck
    {
        $tb = $set->trialBalance;
        $details = ($tb['balanced'] ?? false) ? [] : [sprintf('Saldo akhir debit %s tidak sama dengan kredit %s.', rupiah((float) $tb['total_closing_debit']), rupiah((float) $tb['total_closing_credit']))];

        return new FinanceCheck('LK-1', 'Neraca saldo seimbang (Σ debit = Σ kredit)', FinanceCheck::BLOCK, $details);
    }

    private function unjournaled(string $period, CarbonImmutable $start, CarbonImmutable $end): FinanceCheck
    {
        $details = (new PendingDocuments($this->sources, new AccountingPeriods))->list(null, $period)
            ->map(fn (SourceDocument $document) => "{$document->type->label()} {$document->number} ({$document->date->translatedFormat('d M Y')}) belum dijurnal.")
            ->all();

        $proposals = SimJournal::query()
            ->where('kind', JournalKind::Auto->value)
            ->where('status', JournalStatus::Proposed->value)
            ->where(fn ($query) => $query
                ->whereBetween('source_date', [$start->toDateString(), $end->subDay()->toDateString()])
                ->orWhere(fn ($inner) => $inner->whereNull('source_date')->where('period', $period)))
            ->orderBy('journal_date')->orderBy('id')
            ->get();
        foreach ($proposals as $journal) {
            $details[] = "Usulan jurnal {$journal->source_number} belum diposting.";
        }

        return new FinanceCheck('LK-2', 'Semua dokumen sumber bulan ini sudah dijurnal dan diposting', FinanceCheck::BLOCK, self::limit($details));
    }

    private function pendingGeneral(string $period): FinanceCheck
    {
        $details = SimJournal::query()
            ->whereIn('kind', [JournalKind::General->value, JournalKind::Reversal->value])
            ->whereIn('status', [JournalStatus::Draft->value, JournalStatus::Submitted->value])
            ->where('period', $period)
            ->orderBy('journal_date')->orderBy('id')
            ->get()
            ->map(fn (SimJournal $journal) => sprintf('%s %s (%s) masih %s.', $journal->kind->label(), $journal->journal_number ?? 'tanpa nomor', $journal->journal_date->translatedFormat('d M Y'), mb_strtolower($journal->status->label())))
            ->all();

        return new FinanceCheck('LK-3', 'Tidak ada jurnal umum/jurnal balik yang menunggu di bulan ini', FinanceCheck::BLOCK, $details);
    }

    /**
     * LK-4: perubahan kas & bank di buku besar dibandingkan dokumen kas bulan itu (kasir, klaim, pemasok, gaji,
     * setoran potongan) ditambah jurnal umum/balik yang menyentuh kas.
     */
    private function cash(StatementSet $set, CarbonImmutable $start, CarbonImmutable $end): FinanceCheck
    {
        $ledger = round((float) $set->cashFlow['net_change'], 2);
        $general = round((float) collect((array) $set->cashFlow['operating'])->whereIn('key', ['general', 'reversal'])->sum('amount'), 2);

        $cashier = (float) SimPayment::query()->whereIn('method', [PaymentMethod::Cash->value, PaymentMethod::NonCash->value])
            ->where('paid_at', '>=', $start)->where('paid_at', '<', $end)->sum('amount');
        $claims = (float) SimClaim::query()->whereNotNull('receipt_number')
            ->whereDate('paid_on', '>=', $start->toDateString())->whereDate('paid_on', '<', $end->toDateString())->sum('approved_amount');
        $suppliers = (float) SimSupplierPayment::query()->where('paid_at', '>=', $start)->where('paid_at', '<', $end)->sum('amount');
        $payroll = (float) SimPayroll::query()->whereNotNull('payment_number')->where('paid_at', '>=', $start)->where('paid_at', '<', $end)->sum('total_net');
        $deductions = SimPayroll::query()->whereNotNull('remittance_number')->where('remitted_at', '>=', $start)->where('remitted_at', '<', $end)->get()
            ->sum(fn (SimPayroll $payroll) => $payroll->deductions());
        $documents = round($cashier + $claims - $suppliers - $payroll - (float) $deductions + $general, 2);

        $details = abs($ledger - $documents) < 0.005 ? [] : [sprintf(
            'Kas & bank di buku besar berubah %s, sedangkan dokumen kas bulan ini %s (kasir %s + klaim %s − pemasok %s − gaji %s − setoran %s ± jurnal umum %s); selisih %s. Biasanya karena dokumen dari bulan tertutup dijurnal terlambat atau jurnal belum diposting.',
            rupiah($ledger), rupiah($documents), rupiah($cashier), rupiah($claims), rupiah($suppliers), rupiah($payroll), rupiah((float) $deductions), rupiah($general), rupiah(round($ledger - $documents, 2)),
        )];

        return new FinanceCheck('LK-4', 'Mutasi kas & bank cocok dengan dokumen kas', FinanceCheck::WARNING, $details);
    }

    /**
     * LK-5: piutang pasien & penjamin di buku besar dibandingkan daftar piutang per akhir bulan (tagihan final,
     * koreksi rincian disetujui, pembayaran, dan klaim yang dibayar sampai tanggal itu).
     */
    private function receivables(float $ledgerPatient, float $ledgerPayer, CarbonImmutable $end): FinanceCheck
    {
        $bills = SimBill::query()->with(['items', 'payments'])
            ->whereNotNull('finalized_at')->where('finalized_at', '<', $end)
            ->get();
        $adjustments = SimBillAdjustment::query()->where('status', BillAdjustmentStatus::Approved->value)->where('decided_at', '<', $end)
            ->get(['sim_bill_id', 'amount'])->groupBy('sim_bill_id')->map(fn ($rows) => (float) $rows->sum('amount'));
        $claimed = SimClaimItem::query()->where('result', ClaimResult::Eligible->value)
            ->whereHas('claim', fn ($query) => $query->whereNotNull('receipt_number')->whereDate('paid_on', '<', $end->toDateString()))
            ->get(['sim_bill_id', 'guarantor_amount'])->groupBy('sim_bill_id')->map(fn ($rows) => (float) $rows->sum('guarantor_amount'));

        $patient = 0.0;
        $payer = 0.0;
        $overpaid = [];
        foreach ($bills as $bill) {
            $payments = $bill->payments->filter(fn (SimPayment $payment) => $payment->paid_at->lt($end));
            $total = (float) $bill->items->sum(fn ($item) => (float) $item->amount) + (float) ($adjustments[$bill->id] ?? 0);
            $balance = round($total - (float) $payments->sum(fn (SimPayment $payment) => (float) $payment->amount), 2);
            if ($balance < 0) {
                $overpaid[] = "Tagihan {$bill->bill_number} kelebihan bayar ".rupiah(-$balance).' (tidak masuk daftar piutang, mengurangi piutang di buku besar).';
            }
            $patient += max(0.0, $balance);
            $guarantor = (float) $payments->filter(fn (SimPayment $payment) => $payment->method === PaymentMethod::Guarantor)->sum(fn (SimPayment $payment) => (float) $payment->amount);
            $payer += max(0.0, round($guarantor - (float) ($claimed[$bill->id] ?? 0), 2));
        }

        $details = [];
        if (abs($ledgerPatient - round($patient, 2)) >= 0.005) {
            $details[] = sprintf('Piutang pasien di buku besar %s, daftar piutang %s (selisih %s).', rupiah($ledgerPatient), rupiah(round($patient, 2)), rupiah(round($ledgerPatient - $patient, 2)));
            $details = [...$details, ...$overpaid];
        }
        if (abs($ledgerPayer - round($payer, 2)) >= 0.005) {
            $details[] = sprintf('Piutang penjamin di buku besar %s, daftar piutang %s (selisih %s).', rupiah($ledgerPayer), rupiah(round($payer, 2)), rupiah(round($ledgerPayer - $payer, 2)));
        }

        return new FinanceCheck('LK-5', 'Piutang pasien & penjamin cocok dengan daftar piutang', FinanceCheck::WARNING, self::limit($details));
    }

    /** LK-6: utang pemasok di buku besar dibandingkan tagihan pemasok disetujui yang belum dibayar per akhir bulan. */
    private function payables(float $ledger, CarbonImmutable $end): FinanceCheck
    {
        $paid = SimSupplierPayment::query()->where('paid_at', '<', $end)->pluck('sim_supplier_invoice_id')->flip();
        $register = round((float) SimSupplierInvoice::query()->with('lines')
            ->whereIn('status', [SupplierInvoiceStatus::Approved->value, SupplierInvoiceStatus::Paid->value])
            ->whereNotNull('decided_at')->where('decided_at', '<', $end)
            ->get()
            ->reject(fn (SimSupplierInvoice $invoice) => $paid->has($invoice->id))
            ->sum(fn (SimSupplierInvoice $invoice) => (float) $invoice->lines->sum(fn ($line) => (float) $line->amount)), 2);

        $details = abs($ledger - $register) < 0.005 ? [] : [sprintf('Utang pemasok di buku besar %s, tagihan pemasok disetujui yang belum dibayar %s (selisih %s).', rupiah($ledger), rupiah($register), rupiah(round($ledger - $register, 2)))];

        return new FinanceCheck('LK-6', 'Utang pemasok cocok dengan daftar utang', FinanceCheck::WARNING, $details);
    }

    /**
     * LK-7: aset tetap & akumulasi penyusutan di buku besar dibandingkan register aset per akhir bulan, dan penyusutan
     * bulan itu sudah ditetapkan.
     */
    private function assets(float $ledgerCost, float $ledgerAccumulated, CarbonImmutable $start, CarbonImmutable $end): FinanceCheck
    {
        $assets = SimAsset::query()->whereDate('acquired_on', '<', $end->toDateString())
            ->where(fn ($query) => $query->whereNull('disposed_on')->orWhereDate('disposed_on', '>=', $end->toDateString()))
            ->get();
        $cost = round((float) $assets->sum(fn (SimAsset $asset) => (float) $asset->acquisition_cost), 2);
        $accumulated = round((float) $assets->sum(fn (SimAsset $asset) => DepreciationSchedule::accumulatedThrough($asset, $start)), 2);

        $details = [];
        if (abs($ledgerCost - $cost) >= 0.005) {
            $details[] = sprintf('Aset tetap di buku besar %s, register aset %s (selisih %s). Aset dicatat di register saat barang diterima, di buku besar saat tagihan pemasoknya disetujui.', rupiah($ledgerCost), rupiah($cost), rupiah(round($ledgerCost - $cost, 2)));
        }
        if (abs($ledgerAccumulated - $accumulated) >= 0.005) {
            $details[] = sprintf('Akumulasi penyusutan di buku besar %s, menurut register aset %s (selisih %s).', rupiah($ledgerAccumulated), rupiah($accumulated), rupiah(round($ledgerAccumulated - $accumulated, 2)));
        }

        $due = $assets->contains(fn (SimAsset $asset) => DepreciationSchedule::amountFor($asset, $start) > 0);
        if ($due && ! SimDepreciationRun::query()->whereDate('period', $start->toDateString())->exists()) {
            $details[] = "Penyusutan aset {$start->translatedFormat('F Y')} belum ditetapkan (menu Aset & Penyusutan).";
        }

        return new FinanceCheck('LK-7', 'Aset tetap & penyusutan cocok dengan register aset', FinanceCheck::WARNING, $details);
    }

    private function balanceSheet(StatementSet $set): FinanceCheck
    {
        $balance = $set->balance;
        $details = ($balance['balanced'] ?? false) ? [] : [sprintf('Aset %s, kewajiban + ekuitas %s.', rupiah((float) $balance['total_assets']), rupiah((float) $balance['total_liabilities_equity']))];

        return new FinanceCheck('LK-8', 'Neraca seimbang (aset = kewajiban + ekuitas)', FinanceCheck::BLOCK, $details);
    }

    /**
     * @param  list<string>  $details
     * @return list<string>
     */
    private static function limit(array $details): array
    {
        if (count($details) <= self::MAX_DETAILS) {
            return $details;
        }

        return [...array_slice($details, 0, self::MAX_DETAILS), 'dan '.(count($details) - self::MAX_DETAILS).' lainnya.'];
    }
}
