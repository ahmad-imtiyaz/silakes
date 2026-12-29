<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalStatus;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Simulation\Finance\FinanceReportSection;
use App\Simulation\Finance\FinanceReportTable;
use Carbon\CarbonImmutable;

/**
 * Cetak & ekspor menu Buku Besar dan Jurnal (langkah 24-3): neraca saldo, buku besar satu akun, dan buku
 * jurnal satu bulan. Angkanya dibaca dari layanan Ledger yang sama dengan layar.
 */
final class LedgerReports
{
    public const REPORTS = ['neraca-saldo' => 'Neraca saldo', 'buku-besar' => 'Buku besar', 'buku-jurnal' => 'Buku jurnal'];

    public function __construct(private Ledger $ledger) {}

    public static function monthLabel(string $period): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $period)->translatedFormat('F Y');
    }

    /** Sisi debit/kredit yang nol dikosongkan, seperti di layar. */
    private static function amount(float $value): ?float
    {
        return abs($value) < 0.005 ? null : $value;
    }

    public function trialBalance(string $period): FinanceReportTable
    {
        $balance = $this->ledger->trialBalance($period);
        $rows = array_map(fn (TrialBalanceRow $row) => [
            $row->account->code,
            $row->account->name,
            $row->account->type->label(),
            self::amount($row->openingDebit()), self::amount($row->openingCredit()),
            self::amount($row->debit), self::amount($row->credit),
            self::amount($row->closingDebit()), self::amount($row->closingCredit()),
        ], $balance->rows);

        return new FinanceReportTable(
            'neraca-saldo',
            'Neraca Saldo '.self::monthLabel($period),
            'Saldo awal, mutasi, dan saldo akhir setiap akun dari jurnal terposting. Jumlah debit harus sama dengan jumlah kredit.',
            [
                'Bulan buku' => self::monthLabel($period),
                'Status bulan' => (new AccountingPeriods)->isClosed($period) ? 'Sudah ditutup' : 'Terbuka',
                'Seimbang' => $balance->isBalanced() ? 'Ya, debit = kredit' : 'Tidak seimbang, periksa jurnal',
            ],
            [new FinanceReportSection(
                'Neraca saldo per akun',
                ['Kode', 'Akun', 'Jenis', 'Saldo awal debit', 'Saldo awal kredit', 'Mutasi debit', 'Mutasi kredit', 'Saldo akhir debit', 'Saldo akhir kredit'],
                $rows,
                [3, 4, 5, 6, 7, 8],
                [null, 'Jumlah', null, $balance->totalOpeningDebit(), $balance->totalOpeningCredit(), $balance->totalDebit(), $balance->totalCredit(), $balance->totalClosingDebit(), $balance->totalClosingCredit()],
                'Belum ada jurnal terposting pada bulan ini.',
            )],
            'buku-besar',
        );
    }

    public function accountLedger(SimAccount $account, string $period, ?SimCostCenter $center = null): FinanceReportTable
    {
        $book = $this->ledger->accountLedger($account, $period, $center);
        $side = $account->normalSide();
        $rows = [[$book->start->translatedFormat('d M Y'), null, null, 'Saldo awal', null, null, null, $side->present($book->opening)]];

        foreach ($book->rows as $row) {
            $rows[] = [
                $row->journal->journal_date->translatedFormat('d M Y'),
                (string) $row->journal->journal_number,
                (string) $row->journal->source_number,
                $row->journal->description,
                $row->line->costCenter?->code,
                self::amount((float) $row->line->debit),
                self::amount((float) $row->line->credit),
                $side->present($row->balance),
            ];
        }

        return new FinanceReportTable(
            'buku-besar',
            "Buku Besar {$account->code} {$account->name}",
            "Mutasi akun dari jurnal terposting dengan saldo berjalan. Saldo dibaca menurut saldo normal {$side->label()}; angka negatif berarti saldonya berlawanan.",
            array_filter([
                'Akun' => $account->label(),
                'Saldo normal' => $side->label(),
                'Bulan buku' => self::monthLabel($period),
                'Pusat biaya' => $center?->label(),
            ]),
            [new FinanceReportSection(
                'Mutasi '.self::monthLabel($period),
                ['Tanggal', 'No. jurnal', 'Dokumen asal', 'Keterangan', 'Pusat biaya', 'Debit', 'Kredit', 'Saldo'],
                $rows,
                [5, 6, 7],
                [null, null, null, 'Jumlah mutasi dan saldo akhir', null, $book->totalDebit(), $book->totalCredit(), $side->present($book->closing())],
            )],
            'buku-besar',
        );
    }

    public function journalBook(string $period): FinanceReportTable
    {
        [$start, $end] = $this->ledger->range($period);
        $journals = SimJournal::query()->with(['lines.account', 'lines.costCenter'])
            ->where('status', JournalStatus::Posted->value)
            ->whereDate('journal_date', '>=', $start->toDateString())
            ->whereDate('journal_date', '<', $end->toDateString())
            ->orderBy('journal_date')->orderBy('posted_at')->orderBy('id')
            ->get();

        $rows = [];
        foreach ($journals as $journal) {
            foreach ($journal->lines as $line) {
                $rows[] = [
                    $journal->journal_date->translatedFormat('d M Y'),
                    (string) $journal->journal_number,
                    $journal->kind->label(),
                    (string) $journal->source_number,
                    $line->account->label(),
                    $line->costCenter?->code,
                    self::amount((float) $line->debit),
                    self::amount((float) $line->credit),
                ];
            }
        }

        return new FinanceReportTable(
            'buku-jurnal',
            'Buku Jurnal '.self::monthLabel($period),
            'Semua jurnal terposting bulan ini, urut tanggal. Setiap jurnal seimbang: jumlah debit = jumlah kredit.',
            ['Bulan buku' => self::monthLabel($period), 'Jumlah jurnal' => (string) $journals->count()],
            [new FinanceReportSection(
                'Baris jurnal',
                ['Tanggal', 'No. jurnal', 'Jenis', 'Dokumen asal', 'Akun', 'Pusat biaya', 'Debit', 'Kredit'],
                $rows,
                [6, 7],
                [null, null, null, null, 'Jumlah', null, round((float) $journals->sum('total_debit'), 2), round((float) $journals->sum('total_credit'), 2)],
                'Belum ada jurnal terposting pada bulan ini.',
            )],
            'buku-jurnal',
        );
    }
}
