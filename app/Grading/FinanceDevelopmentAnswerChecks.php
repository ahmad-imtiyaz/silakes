<?php

namespace App\Grading;

use App\Enums\AccountingPeriodStatus;
use App\Enums\ClaimKind;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\JournalKind;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Enums\PayrollStatus;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimJournalLine;
use App\Models\Simulation\SimPayroll;
use App\Models\SimWorkspace;
use App\Simulation\Ledger\PendingDocuments;
use App\Simulation\Ledger\Statements\StatementSet;
use Carbon\CarbonImmutable;

/**
 * Baris kunci jawaban U-05B pengembangan (Tahap 3, rancangan 20 "Bukti praktik buatan sendiri"): jurnal dokumen
 * sumber bulan lalu, jurnal umum utilitas, daftar gaji bulan lalu, klaim JKN & asuransi bulan lalu, dan laporan
 * keuangan bulan lalu yang ditetapkan. "Bulan lalu" dihitung dari tanggal muat ruang simulasi. Dua jebakan klaim
 * diperiksa AnswerKey sendiri.
 */
final class FinanceDevelopmentAnswerChecks
{
    private string $previous;

    public function __construct(SimWorkspace $workspace)
    {
        $this->previous = CarbonImmutable::parse(($workspace->seeded_at ?? now())->format('Y-m-d'))->subMonthNoOverflow()->format('Y-m');
    }

    /**
     * @param  array<string, mixed>  $expected  expected_results['U-05B']
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function rows(array $expected): array
    {
        $rows = [];
        $ledger = (array) ($expected['ledger'] ?? []);

        if (is_array($ledger['depreciation_journal'] ?? null)) {
            $rows[] = $this->journalSourcesCheck($ledger['depreciation_journal']);
        }

        if (is_array($ledger['general_journal'] ?? null)) {
            $rows[] = $this->generalJournalCheck($ledger['general_journal']);
        }

        if (is_array($expected['payroll'] ?? null)) {
            $rows[] = $this->payrollCheck($expected['payroll']);
        }

        if (is_array($expected['claim_jkn'] ?? null)) {
            $rows[] = $this->jknClaimCheck($expected['claim_jkn']);
        }

        if (is_array($expected['claim_insurance'] ?? null)) {
            $rows[] = $this->insuranceClaimCheck($expected['claim_insurance']);
        }

        if ($ledger !== []) {
            $rows[] = $this->statementsCheck();
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function journalSourcesCheck(array $expected): array
    {
        $amount = (float) ($expected['amount'] ?? 0);
        $pending = app(PendingDocuments::class)->list(null, $this->previous)->count();
        $journal = SimJournal::query()->with('lines.account')
            ->where('source_type', JournalSourceType::Depreciation->value)
            ->where('status', JournalStatus::Posted->value)
            ->where('period', $this->previous)
            ->latest('id')->first();
        $matches = $journal !== null
            && $this->hasLine($journal, (string) ($expected['debit'] ?? ''), 'debit', $amount)
            && $this->hasLine($journal, (string) ($expected['credit'] ?? ''), 'credit', $amount);

        return $this->row('u05b.journal_sources', 'Jurnal dokumen sumber bulan lalu',
            'Semua dokumen sumber bulan lalu dijurnal & diposting; jurnal penyusutan Dr '.($expected['debit'] ?? '').' / Cr '.($expected['credit'] ?? '').' '.rupiah($amount),
            ($pending > 0 ? "{$pending} dokumen belum dijurnal" : 'Tidak ada dokumen yang belum dijurnal')
                .' · '.($journal !== null ? "penyusutan {$journal->journal_number} ".rupiah((float) $journal->total_debit) : 'jurnal penyusutan belum diposting'),
            match (true) {
                $pending === 0 && $matches => 'match',
                $journal !== null && ! $matches => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function generalJournalCheck(array $expected): array
    {
        $amount = (float) ($expected['amount'] ?? 0);
        $journals = SimJournal::query()->with(['lines.account', 'lines.costCenter'])
            ->where('kind', JournalKind::General->value)
            ->whereNotIn('status', [JournalStatus::Rejected->value])
            ->orderByDesc('id')->get();
        $posted = $journals->first(fn (SimJournal $journal) => $journal->status === JournalStatus::Posted
            && $this->hasLine($journal, (string) ($expected['debit'] ?? ''), 'debit', $amount, (string) ($expected['cost_center'] ?? ''))
            && $this->hasLine($journal, (string) ($expected['credit'] ?? ''), 'credit', $amount));
        $latest = $journals->first();

        return $this->row('u05b.general_journal', 'Jurnal umum tagihan utilitas bulan lalu',
            'Dr '.($expected['debit'] ?? '').' ('.($expected['cost_center'] ?? '').') / Cr '.($expected['credit'] ?? '').' '.rupiah($amount).', disetujui Pemberi Persetujuan',
            match (true) {
                $posted !== null => "{$posted->journal_number} disetujui, ".rupiah((float) $posted->total_debit),
                $latest !== null => ($latest->journal_number ?? 'Draf').': '.$latest->status->label().', '.rupiah((float) $latest->total_debit),
                default => 'Belum ada jurnal umum',
            },
            match (true) {
                $posted !== null => 'match',
                $latest !== null && $latest->status === JournalStatus::Posted => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function payrollCheck(array $expected): array
    {
        $net = (float) ($expected['net'] ?? 0);
        $gross = (float) ($expected['gross'] ?? 0);
        $payroll = SimPayroll::query()->whereRaw('substr(period, 1, 7) = ?', [$this->previous])
            ->where('status', '!=', PayrollStatus::Cancelled->value)->latest('id')->first();
        $same = $payroll !== null
            && (int) $payroll->employee_count === (int) ($expected['employees'] ?? 0)
            && abs((float) $payroll->total_gross - $gross) < 0.5
            && abs((float) $payroll->total_net - $net) < 0.5;

        return $this->row('u05b.payroll', 'Daftar gaji bulan lalu',
            ($expected['employees'] ?? 0).' pegawai, bruto '.rupiah($gross).' (lembur '.rupiah((float) ($expected['overtime'] ?? 0)).'), neto '.rupiah($net).'; disetujui dan dibayar',
            $payroll === null ? 'Belum ada daftar gaji bulan lalu'
                : "{$payroll->payroll_number}: {$payroll->employee_count} pegawai, bruto ".rupiah((float) $payroll->total_gross).', neto '.rupiah((float) $payroll->total_net).' · '.$payroll->status->label(),
            match (true) {
                $payroll === null => 'pending',
                ! $same => 'mismatch',
                $payroll->status === PayrollStatus::Paid => 'match',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function jknClaimCheck(array $expected): array
    {
        $approved = (float) ($expected['approved_amount'] ?? 0);
        $claim = $this->regularClaim((string) ($expected['payer'] ?? ''));
        $eligible = $claim?->items->where('result', ClaimResult::Eligible)->count() ?? 0;
        $same = $claim !== null && $eligible === (int) ($expected['eligible'] ?? 0) && abs((float) $claim->approved_amount - $approved) < 0.5;

        return $this->row('u05b.claim_jkn', 'Berkas klaim JKN bulan lalu',
            ($expected['eligible'] ?? 0).' layak, disetujui '.rupiah($approved).' (selisih +'.rupiah((float) ($expected['difference'] ?? 0)).'); pembayaran klaim dicatat (BKM-)',
            $claim === null ? 'Belum ada berkas klaim reguler yang diajukan'
                : "{$claim->claim_number}: {$eligible} layak, disetujui ".rupiah((float) $claim->approved_amount).($claim->receipt_number ? ", dibayar {$claim->receipt_number}" : ', belum dibayar'),
            match (true) {
                $claim === null => 'pending',
                ! $same => 'mismatch',
                $claim->receipt_number !== null => 'match',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function insuranceClaimCheck(array $expected): array
    {
        $approved = (float) ($expected['approved_amount'] ?? 0);
        $claim = $this->regularClaim((string) ($expected['payer'] ?? ''));
        $item = $claim?->items->first(fn ($item) => $item->visit?->patient?->rm_number === ($expected['rm_number'] ?? null));
        $same = $item !== null && $item->result === ClaimResult::Eligible && abs((float) $item->approved_amount - $approved) < 0.5 && abs((float) $item->difference) < 0.5;

        return $this->row('u05b.claim_insurance', 'Berkas klaim asuransi bulan lalu',
            ($expected['rm_number'] ?? '').' layak, dibayar sesuai tagihan '.rupiah($approved).', selisih Rp0',
            $claim === null ? 'Belum ada berkas klaim asuransi yang diajukan'
                : "{$claim->claim_number}: ".($item?->result?->label() ?? '–').', disetujui '.rupiah((float) ($item->approved_amount ?? 0)).($claim->receipt_number ? ", dibayar {$claim->receipt_number}" : ', belum dibayar'),
            match (true) {
                $claim === null => 'pending',
                ! $same => 'mismatch',
                $claim->receipt_number !== null => 'match',
                default => 'pending',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function statementsCheck(): array
    {
        $row = SimAccountingPeriod::query()->where('period', $this->previous)->first();
        $set = is_array($row?->statements) && $row->statements !== [] ? StatementSet::fromArray($row->statements) : null;
        $balanced = (bool) ($set?->balance['balanced'] ?? false);

        return $this->row('u05b.financial_statements', 'Laporan keuangan bulan lalu',
            'Pemeriksaan LK-1–LK-8 lolos (peringatan bercatatan), laporan LKB- ditetapkan Pemberi Persetujuan, neraca seimbang',
            match (true) {
                $row === null || $row->status === AccountingPeriodStatus::Open => 'Belum diajukan',
                $row->status === AccountingPeriodStatus::Submitted => 'Diajukan, menunggu penetapan',
                default => "{$row->statement_number} ditetapkan: ".($set->surplus() >= 0 ? 'surplus ' : 'defisit ').rupiah(abs($set->surplus())).', aset '.rupiah((float) ($set->balance['total_assets'] ?? 0)).($balanced ? ', neraca seimbang' : ', neraca tidak seimbang'),
            },
            match (true) {
                $row?->status === AccountingPeriodStatus::Closed => $balanced ? 'match' : 'mismatch',
                default => 'pending',
            });
    }

    private function regularClaim(string $payerCode): ?SimClaim
    {
        return SimClaim::query()->with(['items.visit.patient'])
            ->whereHas('payer', fn ($query) => $query->where('code', $payerCode))
            ->where('kind', ClaimKind::Regular->value)
            ->where('status', '!=', ClaimStatus::Draft->value)
            ->whereRaw('substr(service_month, 1, 7) = ?', [$this->previous])
            ->orderBy('id')->first();
    }

    /** Jumlah sisi debit/kredit satu akun (dan pusat biaya bila diminta) di jurnal itu sama dengan nilai kunci. */
    private function hasLine(SimJournal $journal, string $account, string $side, float $amount, string $costCenter = ''): bool
    {
        $total = (float) $journal->lines
            ->filter(fn (SimJournalLine $line) => $line->account?->code === $account && ($costCenter === '' || $line->costCenter?->code === $costCenter))
            ->sum(fn (SimJournalLine $line) => (float) $line->{$side});

        return abs($total - $amount) < 0.5;
    }

    private function row(string $key, string $title, string $expected, string $actual, string $status): array
    {
        return ['key' => $key, 'unit' => 'U-05B', 'title' => $title, 'expected' => $expected, 'actual' => $actual, 'status' => $status];
    }
}
