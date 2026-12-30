<?php

namespace App\Http\Controllers;

use App\Enums\AccountingPeriodStatus;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\Simulation\SimFacility;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\LedgerReports;
use App\Simulation\Ledger\Statements\FinancialStatements;
use App\Simulation\Ledger\Statements\StatementAccess;
use App\Simulation\Ledger\Statements\StatementChecks;
use App\Simulation\Ledger\Statements\StatementReports;
use App\Simulation\Ledger\Statements\StatementSet;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use App\Support\SheetDownload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak & ekspor menu Laporan Keuangan (langkah 24-5c): empat laporan satu bulan. Bulan yang sudah diajukan atau
 * ditetapkan dibaca dari angka yang dibekukan; bulan terbuka dihitung dari buku besar. Semua memuat label simulasi.
 */
class SimStatementController
{
    public function print(Request $request, SimWorkspace $workspace, string $period, FinancialStatements $statements, StatementChecks $checker, StatementReports $reports): View
    {
        [$set, $row, $checks, $status] = $this->resolve($request, $workspace, $period, $statements, $checker);
        $names = User::query()->whereIn('id', array_filter([$row?->submitted_by, $row?->decided_by]))->pluck('name', 'id');

        return view('simulation.print.financial-statements', [
            'tables' => $reports->all($set, $row?->statement_number, $status),
            'checks' => $checks,
            'monthLabel' => LedgerReports::monthLabel($period),
            'submitterName' => $row?->submitted_by ? $names[$row->submitted_by] ?? null : null,
            'deciderName' => $row?->status === AccountingPeriodStatus::Closed && $row->decided_by ? $names[$row->decided_by] ?? null : null,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function export(Request $request, SimWorkspace $workspace, string $period, string $format, FinancialStatements $statements, StatementChecks $checker, StatementReports $reports): Response
    {
        [$set, $row, , $status] = $this->resolve($request, $workspace, $period, $statements, $checker);
        $tables = $reports->all($set, $row?->statement_number, $status);
        $file = 'laporan-keuangan-'.$period.'-'.now()->format('Ymd-His');

        if ($format === 'csv') {
            $lines = [];
            foreach ($tables as $table) {
                $lines = [...$lines, ...($lines === [] ? $table->lines() : [[], ...array_slice($table->lines(), 1)])];
            }

            return ReportExporter::csvResponse($lines, $file.'.csv');
        }

        $sheets = [];
        foreach ($tables as $key => $table) {
            $sheets[StatementReports::KEYS[$key]] = ['lines' => $table->lines(), 'bold' => [$table->headerIndex()]];
        }

        return SheetDownload::xlsx($sheets, $file.'.xlsx');
    }

    /**
     * @return array{0: StatementSet, 1: ?SimAccountingPeriod, 2: list<FinanceCheck>, 3: string}
     */
    private function resolve(Request $request, SimWorkspace $workspace, string $period, FinancialStatements $statements, StatementChecks $checker): array
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(StatementAccess::canOpen(), 403, 'Laporan Keuangan untuk Bagian Keuangan, Pemberi Persetujuan, dan Pimpinan (U-05B).');
        abort_unless(in_array($period, (new AccountingPeriods)->months(), true), 404);

        $row = SimAccountingPeriod::query()->where('period', $period)->first();
        $frozen = $row !== null && $row->status !== AccountingPeriodStatus::Open && is_array($row->statements) && $row->statements !== [];
        $set = $frozen ? StatementSet::fromArray((array) $row->statements) : $statements->for($period);
        $checks = $frozen ? FinanceCheck::listFrom($row->checks) : $checker->for($set);
        $status = match (true) {
            $row?->status === AccountingPeriodStatus::Closed => 'Ditetapkan',
            $row?->status === AccountingPeriodStatus::Submitted => 'Diajukan, menunggu penetapan',
            $period >= now()->format('Y-m') => 'Sementara (bulan berjalan)',
            default => 'Terbuka (belum ditetapkan)',
        };

        return [$set, $row, $checks, $status];
    }
}
