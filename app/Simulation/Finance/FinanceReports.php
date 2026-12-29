<?php

namespace App\Simulation\Finance;

use App\Enums\CostSheetStatus;
use App\Enums\PaymentMethod;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimPayroll;
use App\Models\Simulation\SimReconciliation;
use App\Models\Simulation\SimSupplierPayment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Laporan menu "Rekonsiliasi & Laporan" (dokumen Bu Arum: "Laporan rekonsiliasi, ringkasan
 * realisasi anggaran, dan biaya per unit layanan", ditambah laporan kas dan piutang). Setiap
 * laporan dibangun sekali sebagai FinanceReportTable untuk layar, cetak, dan ekspor.
 */
class FinanceReports
{
    public const REPORTS = [
        'rekonsiliasi' => 'Rekonsiliasi',
        'realisasi' => 'Realisasi anggaran',
        'kas' => 'Kas',
        'piutang' => 'Piutang',
        'biaya' => 'Biaya per layanan',
    ];

    public function __construct(
        private ReconciliationChecker $checker,
        private BudgetReport $budgets,
        private ReceivablesReport $receivables,
        private CostSheetCalculator $calculator,
    ) {}

    public function build(string $report, CarbonInterface $start, CarbonInterface $end): FinanceReportTable
    {
        return match ($report) {
            'realisasi' => $this->budget((int) $end->year),
            'kas' => $this->cash($start, $end),
            'piutang' => $this->receivables($end),
            'biaya' => $this->unitCosts($start, $end),
            default => $this->reconciliation($start, $end),
        };
    }

    public function reconciliation(CarbonInterface $start, CarbonInterface $end): FinanceReportTable
    {
        $result = $this->checker->check($start, $end);

        return $this->reconciliationTable(
            'Rekonsiliasi kasir, tagihan, dan pembayaran',
            ['Periode' => self::period($start, $end), 'Status' => 'Belum difinalisasi (angka per saat diunduh)'],
            $result->summary,
            array_map(fn (ReconciliationFinding $finding) => $finding->toArray(), $result->findings),
            array_map(fn (VisitBalance $balance) => $balance->toArray(), $result->balances),
        );
    }

    /** Berita rekonsiliasi final: dibangun dari salinan saat finalisasi, bukan dari data sekarang. */
    public function finalized(SimReconciliation $reconciliation): FinanceReportTable
    {
        $summary = (array) $reconciliation->summary;

        return $this->reconciliationTable(
            'Berita rekonsiliasi '.$reconciliation->reconciliation_number,
            [
                'Periode' => self::period($reconciliation->period_start, $reconciliation->period_end),
                'Difinalisasi' => $reconciliation->finalized_at->translatedFormat('d M Y H:i'),
                'Catatan tindak lanjut' => (string) ($reconciliation->notes ?? '–'),
            ],
            $summary,
            array_values((array) $reconciliation->findings),
            array_values((array) ($summary['balances'] ?? [])),
            'rekonsiliasi-'.strtolower($reconciliation->reconciliation_number),
        );
    }

    /**
     * @param  array<string, string>  $meta
     * @param  array<mixed>  $summary
     * @param  list<mixed>  $findings
     * @param  list<mixed>  $balances
     */
    private function reconciliationTable(string $title, array $meta, array $summary, array $findings, array $balances, string $key = 'rekonsiliasi'): FinanceReportTable
    {
        $value = fn (string $key): float => round((float) ($summary[$key] ?? 0), 2);

        $findingRows = [];
        foreach ($findings as $finding) {
            $finding = (array) $finding;
            $findingRows[] = [
                (string) ($finding['code'] ?? ''),
                (string) ($finding['title'] ?? ''),
                (string) ($finding['message'] ?? ''),
                implode(', ', array_map(strval(...), (array) ($finding['refs'] ?? []))),
                round((float) ($finding['amount'] ?? 0), 2),
            ];
        }

        $balanceRows = [];
        $totals = [0.0, 0.0, 0.0];
        foreach ($balances as $balance) {
            $balance = (array) $balance;
            $row = [round((float) ($balance['total'] ?? 0), 2), round((float) ($balance['paid'] ?? 0), 2), round((float) ($balance['balance'] ?? 0), 2)];
            $balanceRows[] = [
                (string) ($balance['visit_number'] ?? ''), (string) ($balance['bill_number'] ?? ''), (string) ($balance['rm_number'] ?? ''),
                (string) ($balance['patient'] ?? ''), (string) ($balance['payer'] ?? ''), (string) ($balance['status'] ?? ''), ...$row,
            ];
            $totals = [$totals[0] + $row[0], $totals[1] + $row[1], $totals[2] + $row[2]];
        }

        return new FinanceReportTable($key, $title,
            'Cakupan: tagihan kunjungan yang selesai dalam periode; kas kasir: kuitansi bertanggal dalam periode. Pemeriksaan R-1 sampai R-6.',
            $meta,
            [
                new FinanceReportSection('Ringkasan', ['Uraian', 'Jumlah', 'Nilai (Rp)'], [
                    ['Tagihan diperiksa', (int) ($summary['bills'] ?? 0), $value('billed')],
                    ['Sudah dibayar', null, $value('paid')],
                    ['Sisa tagihan', null, $value('outstanding')],
                    ['Kelebihan bayar', null, $value('overpaid')],
                    ['Kas masuk kasir (kuitansi)', (int) ($summary['receipts'] ?? 0), $value('cash_in')],
                    ['Dijamin penjamin', null, $value('guarantor_in')],
                    ['Kunjungan selesai', (int) ($summary['visits_done'] ?? 0), null],
                ], [2]),
                new FinanceReportSection('Temuan', ['Kode', 'Temuan', 'Uraian', 'Dokumen', 'Nilai (Rp)'], $findingRows, [4], empty: 'Tidak ada temuan: kasir, tagihan, dan pembayaran cocok.'),
                new FinanceReportSection('Saldo per kunjungan', ['No. kunjungan', 'No. tagihan', 'No. RM', 'Pasien', 'Penjamin', 'Status', 'Total tagihan', 'Dibayar', 'Sisa'],
                    $balanceRows, [6, 7, 8], ['Jumlah', null, null, null, null, null, round($totals[0], 2), round($totals[1], 2), round($totals[2], 2)],
                    'Belum ada tagihan untuk kunjungan yang selesai pada periode ini.'),
            ]);
    }

    public function budget(int $year): FinanceReportTable
    {
        $summary = $this->budgets->forYear($year);
        $rows = [];
        foreach ($summary->rows as $row) {
            $rows[] = [
                $row->costCenter?->label() ?? 'Belum dipasang',
                $row->account?->label() ?? 'Belum dipasang',
                $row->ceiling, $row->commitment, $row->realization, $row->remaining(),
                implode(', ', [...$row->budgetNumbers, ...$row->orderNumbers, ...$row->paymentNumbers]),
            ];
        }

        return new FinanceReportTable('realisasi', 'Ringkasan realisasi anggaran '.$year,
            'Pagu dari usulan disetujui; komitmen dari pesanan logistik; realisasi dari tagihan pemasok yang dibayar; sisa = pagu − komitmen − realisasi.',
            ['Tahun anggaran' => (string) $year],
            [new FinanceReportSection('Realisasi per pusat biaya dan akun', ['Pusat biaya', 'Akun', 'Pagu', 'Komitmen', 'Realisasi', 'Sisa', 'Dokumen asal'], $rows, [2, 3, 4, 5],
                ['Jumlah', null, $summary->ceiling(), $summary->commitment(), $summary->realization(), $summary->remaining(), null],
                'Belum ada anggaran atau pesanan pada tahun ini.')]);
    }

    public function cash(CarbonInterface $start, CarbonInterface $end): FinanceReportTable
    {
        $from = CarbonImmutable::instance($start)->startOfDay();
        $to = CarbonImmutable::instance($end)->endOfDay();

        $payments = SimPayment::query()->whereBetween('paid_at', [$from, $to])->get(['amount', 'method', 'paid_at']);
        $supplier = SimSupplierPayment::query()->whereBetween('paid_at', [$from, $to])->get(['amount', 'paid_at', 'payment_number']);
        // Tahap 3: penerimaan klaim penjamin (BKM-), pembayaran gaji & setoran potongan (BKK-).
        $claims = SimClaim::query()->whereNotNull('receipt_number')
            ->whereDate('paid_on', '>=', $from->toDateString())->whereDate('paid_on', '<=', $to->toDateString())
            ->get(['approved_amount', 'paid_on'])
            ->map(fn (SimClaim $claim) => ['day' => $claim->paid_on->toDateString(), 'amount' => (float) $claim->approved_amount]);
        $payroll = SimPayroll::query()->whereNotNull('payment_number')->whereBetween('paid_at', [$from, $to])->get(['paid_at', 'total_net'])
            ->map(fn (SimPayroll $row) => ['day' => $row->paid_at->toDateString(), 'amount' => (float) $row->total_net])
            ->merge(SimPayroll::query()->whereNotNull('remittance_number')->whereBetween('remitted_at', [$from, $to])->get(['remitted_at', 'total_contribution', 'total_tax'])
                ->map(fn (SimPayroll $row) => ['day' => $row->remitted_at->toDateString(), 'amount' => $row->deductions()]));

        $days = $payments->map(fn (SimPayment $p) => $p->paid_at->toDateString())
            ->merge($supplier->map(fn (SimSupplierPayment $p) => $p->paid_at->toDateString()))
            ->merge($claims->pluck('day'))
            ->merge($payroll->pluck('day'))
            ->unique()->sort()->values();

        $rows = [];
        $totals = array_fill(0, 7, 0.0);
        foreach ($days as $day) {
            $onDay = $payments->filter(fn (SimPayment $p) => $p->paid_at->toDateString() === $day);
            $sum = fn (PaymentMethod $method): float => round((float) $onDay->filter(fn (SimPayment $p) => $p->method === $method)->sum(fn (SimPayment $p) => (float) $p->amount), 2);
            $out = round((float) $supplier->filter(fn (SimSupplierPayment $p) => $p->paid_at->toDateString() === $day)->sum(fn (SimSupplierPayment $p) => (float) $p->amount), 2);
            $claimIn = round((float) $claims->where('day', $day)->sum('amount'), 2);
            $payrollOut = round((float) $payroll->where('day', $day)->sum('amount'), 2);
            $values = [$sum(PaymentMethod::Cash), $sum(PaymentMethod::NonCash), $sum(PaymentMethod::Guarantor), $claimIn, $out, $payrollOut];
            $values[] = round($values[0] + $values[1] + $claimIn - $out - $payrollOut, 2);

            $rows[] = [CarbonImmutable::parse((string) $day)->translatedFormat('d M Y'), ...$values];
            foreach ($values as $i => $amount) {
                $totals[$i] = round($totals[$i] + $amount, 2);
            }
        }

        return new FinanceReportTable('kas', 'Laporan kas',
            'Kas masuk kasir = tunai + non-tunai (bersih setelah koreksi). Dijamin penjamin bukan kas (menjadi piutang penjamin) sampai klaimnya dibayar (BKM). Kas keluar = pembayaran tagihan pemasok, gaji, dan setoran potongan gaji (BKK).',
            ['Periode' => self::period($start, $end)],
            [new FinanceReportSection('Kas per hari', ['Tanggal', 'Tunai', 'Non-tunai', 'Dijamin penjamin', 'Klaim diterima', 'Kas keluar ke pemasok', 'Gaji & setoran potongan', 'Kas bersih'], $rows, [1, 2, 3, 4, 5, 6, 7],
                ['Jumlah', ...$totals], 'Tidak ada penerimaan atau pengeluaran kas pada periode ini.')]);
    }

    public function receivables(CarbonInterface $asOf): FinanceReportTable
    {
        $rows = $this->receivables->rows($asOf);
        $totals = ReceivablesReport::totals($rows);
        $lines = [];

        foreach ($rows as $row) {
            $lines[] = [
                $row->bill->bill_number,
                (string) $row->bill->visit?->patient?->rm_number,
                (string) $row->bill->visit?->patient?->name,
                (string) $row->bill->payer?->name,
                $row->bill->finalized_at?->translatedFormat('d M Y') ?? '–',
                $row->ageDays,
                ReceivablesReport::BUCKETS[$row->bucket()],
                $row->patient,
                $row->guarantor,
            ];
        }

        $aging = [];
        foreach (ReceivablesReport::BUCKETS as $key => $label) {
            $aging[] = [$label, $totals['patient'][$key], $totals['guarantor'][$key], round($totals['patient'][$key] + $totals['guarantor'][$key], 2)];
        }

        return new FinanceReportTable('piutang', 'Daftar piutang simulasi',
            'Piutang pasien = sisa tagihan final; piutang penjamin = pembayaran "dijamin penjamin" (klaim belum ditagih). Umur dari tanggal tagihan final.',
            ['Per tanggal' => CarbonImmutable::instance($asOf)->translatedFormat('d M Y')],
            [
                new FinanceReportSection('Umur piutang', ['Umur', 'Piutang pasien', 'Piutang penjamin', 'Jumlah'], $aging, [1, 2, 3],
                    ['Jumlah', $totals['patient_total'], $totals['guarantor_total'], round($totals['patient_total'] + $totals['guarantor_total'], 2)]),
                new FinanceReportSection('Rincian per tagihan', ['No. tagihan', 'No. RM', 'Pasien', 'Penjamin', 'Tanggal final', 'Umur (hari)', 'Kelompok umur', 'Piutang pasien', 'Piutang penjamin'], $lines, [7, 8],
                    ['Jumlah', null, null, null, null, null, null, $totals['patient_total'], $totals['guarantor_total']], 'Tidak ada piutang.'),
            ]);
    }

    public function unitCosts(CarbonInterface $start, CarbonInterface $end): FinanceReportTable
    {
        $sheets = SimCostSheet::query()->with(['lines', 'serviceType', 'costCenter'])
            ->where('status', CostSheetStatus::Final->value)
            ->whereDate('period_start', '>=', CarbonImmutable::instance($start)->startOfMonth()->toDateString())
            ->whereDate('period_start', '<=', CarbonImmutable::instance($end)->toDateString())
            ->orderBy('period_start')->orderBy('sheet_number')
            ->get();

        $rows = [];
        foreach ($sheets as $sheet) {
            $result = $this->calculator->calculate($sheet);
            $rows[] = [
                $sheet->sheet_number,
                $sheet->period_start->translatedFormat('F Y'),
                $sheet->costCenter->label(),
                $sheet->serviceType->name,
                $result->direct, $result->allocated, $result->total(), $sheet->volume,
                $result->unitCost(), $result->tariff, $result->difference(),
            ];
        }

        return new FinanceReportTable('biaya', 'Biaya per unit layanan',
            'Biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume, dibandingkan dengan tarif umum yang dibekukan saat lembar biaya final. Selisih negatif: tarif belum menutup biaya.',
            ['Periode' => self::period($start, $end)],
            [new FinanceReportSection('Lembar biaya final', ['No. lembar', 'Periode', 'Pusat biaya', 'Layanan', 'Biaya langsung', 'Alokasi bersama', 'Total biaya', 'Volume', 'Biaya per layanan', 'Tarif', 'Selisih tarif'],
                $rows, [4, 5, 6, 8, 9, 10], empty: 'Belum ada lembar biaya final pada periode ini.')]);
    }

    public static function period(CarbonInterface $start, CarbonInterface $end): string
    {
        return $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y');
    }
}
