<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimJournal;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceReportTable;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\LedgerAccess;
use App\Simulation\Ledger\LedgerReports;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak & ekspor menu Jurnal dan Buku Besar (langkah 24-3): bukti jurnal, neraca saldo, buku besar satu akun,
 * dan buku jurnal satu bulan. Semua memuat label DATA SIMULASI.
 */
class SimLedgerController
{
    public function journal(Request $request, SimWorkspace $workspace, int $journal): View
    {
        $this->enter($request, $workspace);

        $model = SimJournal::query()->with(['lines.account', 'lines.costCenter', 'reverses', 'preparer:id,name', 'decider:id,name', 'poster:id,name'])->findOrFail($journal);

        return view('simulation.print.journal', [
            'journal' => $model,
            'facility' => SimFacility::query()->orderBy('id')->first(),
            'roles' => [
                'preparer' => SimRole::tryFrom((string) $model->preparer_sim_role)?->label(),
                'decider' => SimRole::tryFrom((string) $model->decider_sim_role)?->label(),
                'poster' => SimRole::tryFrom((string) $model->poster_sim_role)?->label(),
            ],
        ]);
    }

    public function report(Request $request, SimWorkspace $workspace, string $report, LedgerReports $reports): View
    {
        return view('simulation.print.finance-report', [
            'table' => $this->table($request, $workspace, $report, $reports),
            'facility' => SimFacility::query()->orderBy('id')->first(),
            'signers' => null,
        ]);
    }

    public function export(Request $request, SimWorkspace $workspace, string $report, string $format, LedgerReports $reports): Response
    {
        $table = $this->table($request, $workspace, $report, $reports);

        return $format === 'csv'
            ? ReportExporter::csvResponse($table->lines(), $table->fileName('csv'))
            : ReportExporter::xlsxResponse($table->lines(), $table->fileName('xlsx'), LedgerReports::REPORTS[$report], $table->headerIndex());
    }

    private function table(Request $request, SimWorkspace $workspace, string $report, LedgerReports $reports): FinanceReportTable
    {
        $this->enter($request, $workspace);

        $months = (new AccountingPeriods)->months();
        abort_if($months === [], 404);
        $period = (string) $request->query('periode', '');
        $period = in_array($period, $months, true) ? $period : $months[0];

        if ($report === 'buku-besar') {
            $account = SimAccount::withTrashed()->findOrFail((int) $request->query('akun'));
            $center = $request->filled('pusat') && ! $account->type->isBalanceSheet()
                ? SimCostCenter::withTrashed()->findOrFail((int) $request->query('pusat'))
                : null;

            return $reports->accountLedger($account, $period, $center);
        }

        return $report === 'buku-jurnal' ? $reports->journalBook($period) : $reports->trialBalance($period);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(LedgerAccess::canOpen(), 403, 'Jurnal & buku besar untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');
    }
}
