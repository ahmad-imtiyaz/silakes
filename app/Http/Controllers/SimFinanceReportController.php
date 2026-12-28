<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Finance\ReconciliationIndex;
use App\Models\Simulation\SimCostSheet;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimReconciliation;
use App\Models\SimWorkspace;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Finance\FinanceReports;
use App\Simulation\Finance\FinanceReportTable;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak & ekspor U-05B lanjutan (langkah 16-5): lembar biaya, berita rekonsiliasi, laporan menu
 * Rekonsiliasi & Laporan (.xlsx/.csv), dan daftar piutang. Semua memuat label DATA SIMULASI.
 */
class SimFinanceReportController
{
    public function costSheet(Request $request, SimWorkspace $workspace, int $sheet, CostSheetCalculator $calculator): View
    {
        $this->enter($request, $workspace);
        abort_unless(FinanceAccess::canOpen(), 403, 'Lembar biaya hanya untuk peran keuangan (U-05B).');

        $model = SimCostSheet::query()->with(['lines.account', 'costCenter', 'serviceType', 'preparer:id,name', 'finalizer:id,name'])->findOrFail($sheet);

        return view('simulation.print.cost-sheet', [
            'sheet' => $model,
            'result' => $calculator->calculate($model),
            'preparerRole' => SimRole::tryFrom((string) $model->preparer_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function reconciliation(Request $request, SimWorkspace $workspace, int $reconciliation, FinanceReports $reports): View
    {
        $this->enter($request, $workspace);
        abort_unless(FinanceAccess::canReconcile(), 403, 'Berita rekonsiliasi untuk Bagian Keuangan dan Kasir (U-05B).');

        $model = SimReconciliation::query()->with('preparer:id,name')->findOrFail($reconciliation);

        return $this->printView($reports->finalized($model), [
            'signers' => ['Disusun oleh', $model->preparer->name ?? '–', SimRole::tryFrom((string) $model->preparer_sim_role)?->label() ?? 'Bagian Keuangan'],
        ]);
    }

    public function report(Request $request, SimWorkspace $workspace, string $report, FinanceReports $reports): View
    {
        return $this->printView($this->table($request, $workspace, $report, $reports));
    }

    public function export(Request $request, SimWorkspace $workspace, string $report, string $format, FinanceReports $reports): Response
    {
        $table = $this->table($request, $workspace, $report, $reports);

        return $format === 'csv'
            ? ReportExporter::csvResponse($table->lines(), $table->fileName('csv'))
            : ReportExporter::xlsxResponse($table->lines(), $table->fileName('xlsx'), 'Laporan keuangan', $table->headerIndex());
    }

    public function receivables(Request $request, SimWorkspace $workspace, FinanceReports $reports): View
    {
        $this->enter($request, $workspace);
        abort_unless(BillIndex::canOpen() || FinanceAccess::canReconcile(), 403, 'Daftar piutang untuk peran tagihan & keuangan (U-05B).');

        return $this->printView($reports->receivables(now()));
    }

    private function table(Request $request, SimWorkspace $workspace, string $report, FinanceReports $reports): FinanceReportTable
    {
        $this->enter($request, $workspace);
        abort_unless(FinanceAccess::canReconcile(), 403, 'Laporan keuangan untuk Bagian Keuangan dan Kasir (U-05B).');
        abort_unless(array_key_exists($report, FinanceAccess::reports()), 403, 'Laporan ini hanya untuk peran keuangan lanjutan (U-05B).');

        [$from, $to] = ReconciliationIndex::resolvePeriod((string) $request->query('mulai', ''), (string) $request->query('sampai', ''));

        return $reports->build($report, $from, $to);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function printView(FinanceReportTable $table, array $extra = []): View
    {
        return view('simulation.print.finance-report', [
            'table' => $table,
            'facility' => SimFacility::query()->orderBy('id')->first(),
            'signers' => null,
            ...$extra,
        ]);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
    }
}
