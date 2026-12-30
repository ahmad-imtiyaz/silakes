<?php

namespace App\Simulation\Ledger\Statements;

use App\Simulation\Finance\FinanceReportSection;
use App\Simulation\Finance\FinanceReportTable;
use App\Simulation\Ledger\LedgerReports;

/**
 * Cetak & ekspor laporan keuangan bulanan (langkah 24-5c): empat tabel dari satu StatementSet, yang sama dengan layar.
 * Untuk bulan yang sudah ditetapkan, StatementSet dibaca dari angka yang dibekukan (LKB-).
 */
final class StatementReports
{
    public const KEYS = [
        'neraca-saldo' => 'Neraca saldo',
        'laba-rugi' => 'Laba rugi',
        'neraca' => 'Neraca',
        'arus-kas' => 'Arus kas',
    ];

    /**
     * @return array<string, FinanceReportTable> kunci => tabel
     */
    public function all(StatementSet $set, ?string $number, string $statusLabel): array
    {
        return array_combine(array_keys(self::KEYS), array_map(fn (string $key) => $this->table($key, $set, $number, $statusLabel), array_keys(self::KEYS)));
    }

    public function table(string $key, StatementSet $set, ?string $number, string $statusLabel): FinanceReportTable
    {
        $meta = array_filter([
            'Bulan' => LedgerReports::monthLabel($set->period),
            'Status' => $statusLabel,
            'Nomor laporan' => $number,
            'Dasar' => 'Akrual sederhana dari jurnal terposting; persediaan tidak dicatat di neraca (metode pembelian)',
        ]);

        [$title, $description, $sections] = match ($key) {
            'neraca-saldo' => ['Neraca Saldo', 'Saldo awal, mutasi debit/kredit, dan saldo akhir setiap akun dari buku besar.', [$this->trialBalance($set)]],
            'laba-rugi' => ['Laba Rugi', 'Pendapatan (akun 4.x) dikurangi beban (akun 5.x) bulan ini, dengan rincian per pusat biaya.', $this->income($set)],
            'neraca' => ['Neraca', 'Aset = kewajiban + ekuitas pada akhir bulan. Ekuitas memuat surplus/defisit kumulatif sejak saldo awal.', $this->balance($set)],
            default => ['Arus Kas', 'Metode langsung: mutasi akun kas & bank menurut jenis dokumen asalnya.', [$this->cashFlow($set)]],
        };

        return new FinanceReportTable($key, $title.' '.LedgerReports::monthLabel($set->period), $description, $meta, $sections, 'laporan-keuangan');
    }

    private function trialBalance(StatementSet $set): FinanceReportSection
    {
        $tb = $set->trialBalance;
        $rows = array_map(fn (array $row) => [
            $row['code'], $row['name'], (float) $row['opening'], (float) $row['debit'], (float) $row['credit'], (float) $row['closing_debit'], (float) $row['closing_credit'],
        ], (array) ($tb['rows'] ?? []));

        return new FinanceReportSection(
            'Neraca saldo',
            ['Kode', 'Akun', 'Saldo awal', 'Mutasi debit', 'Mutasi kredit', 'Saldo akhir debit', 'Saldo akhir kredit'],
            $rows,
            [2, 3, 4, 5, 6],
            [null, 'Jumlah', null, (float) ($tb['total_debit'] ?? 0), (float) ($tb['total_credit'] ?? 0), (float) ($tb['total_closing_debit'] ?? 0), (float) ($tb['total_closing_credit'] ?? 0)],
            'Belum ada jurnal terposting.',
        );
    }

    /**
     * @return list<FinanceReportSection>
     */
    private function income(StatementSet $set): array
    {
        $in = $set->income;
        $rows = [
            ...array_map(fn (array $row) => ['Pendapatan', $row['code'], $row['name'], (float) $row['amount']], (array) ($in['revenue'] ?? [])),
            ['Pendapatan', null, 'Jumlah pendapatan', (float) ($in['total_revenue'] ?? 0)],
            ...array_map(fn (array $row) => ['Beban', $row['code'], $row['name'], (float) $row['amount']], (array) ($in['expense'] ?? [])),
            ['Beban', null, 'Jumlah beban', (float) ($in['total_expense'] ?? 0)],
        ];

        return [
            new FinanceReportSection('Laba rugi', ['Kelompok', 'Kode', 'Akun', 'Jumlah'], $rows, [3],
                [null, null, (float) ($in['surplus'] ?? 0) >= 0 ? 'Surplus' : 'Defisit', (float) ($in['surplus'] ?? 0)]),
            new FinanceReportSection('Per pusat biaya', ['Kode', 'Pusat biaya', 'Pendapatan', 'Beban', 'Surplus/defisit'],
                array_map(fn (array $row) => [$row['code'], $row['name'], (float) $row['revenue'], (float) $row['expense'], (float) $row['surplus']], (array) ($in['by_cost_center'] ?? [])),
                [2, 3, 4], null, 'Belum ada pendapatan atau beban.'),
        ];
    }

    /**
     * @return list<FinanceReportSection>
     */
    private function balance(StatementSet $set): array
    {
        $bs = $set->balance;
        $map = fn (string $group) => fn (array $row) => [$group, $row['code'], $row['name'], (float) $row['amount']];

        return [
            new FinanceReportSection('Aset', ['Kelompok', 'Kode', 'Akun', 'Jumlah'], array_map($map('Aset'), (array) ($bs['assets'] ?? [])), [3],
                [null, null, 'Jumlah aset', (float) ($bs['total_assets'] ?? 0)]),
            new FinanceReportSection('Kewajiban & ekuitas', ['Kelompok', 'Kode', 'Akun', 'Jumlah'], [
                ...array_map($map('Kewajiban'), (array) ($bs['liabilities'] ?? [])),
                ['Kewajiban', null, 'Jumlah kewajiban', (float) ($bs['total_liabilities'] ?? 0)],
                ...array_map($map('Ekuitas'), (array) ($bs['equity'] ?? [])),
                ['Ekuitas', null, 'Jumlah ekuitas', (float) ($bs['total_equity'] ?? 0)],
            ], [3], [null, null, 'Jumlah kewajiban + ekuitas', (float) ($bs['total_liabilities_equity'] ?? 0)]),
        ];
    }

    private function cashFlow(StatementSet $set): FinanceReportSection
    {
        $cf = $set->cashFlow;
        $rows = [
            ['Saldo awal kas & bank', null, (float) ($cf['opening'] ?? 0)],
            ...array_map(fn (array $row) => ['Operasi', $row['label'], (float) $row['amount']], (array) ($cf['operating'] ?? [])),
            ['Operasi', 'Arus kas bersih dari operasi', (float) ($cf['total_operating'] ?? 0)],
            ...array_map(fn (array $row) => ['Investasi', $row['label'], (float) $row['amount']], (array) ($cf['investing'] ?? [])),
            ['Investasi', 'Arus kas bersih dari investasi', (float) ($cf['total_investing'] ?? 0)],
            ['Kenaikan/penurunan kas', null, (float) ($cf['net_change'] ?? 0)],
            ['Kas di neraca', null, (float) ($cf['balance_sheet_cash'] ?? 0)],
        ];

        return new FinanceReportSection('Arus kas', ['Aktivitas', 'Uraian', 'Jumlah'], $rows, [2],
            ['Saldo akhir kas & bank', null, (float) ($cf['closing'] ?? 0)]);
    }
}
