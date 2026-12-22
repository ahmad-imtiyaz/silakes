<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\Reports\ReportDocument;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\WorkspaceEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Ekspor (Excel/CSV) dan cetak laporan U-03. Isinya memakai ReportTable yang sama dengan layar,
 * sehingga angka ekspor = angka rekap/dasbor untuk saringan yang sama.
 */
class SimReportController
{
    public function recapExport(Request $request, SimWorkspace $workspace, string $format): Response
    {
        $this->enter($request, $workspace);

        return $this->download(ReportDocument::adhoc($this->type($request), $this->filters($request)), $format);
    }

    public function recapPrint(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);

        return $this->print(ReportDocument::adhoc($this->type($request), $this->filters($request)));
    }

    public function reportExport(Request $request, SimWorkspace $workspace, int $report, string $format): Response
    {
        $this->enter($request, $workspace);

        return $this->download(ReportDocument::fromReport(SimReport::query()->findOrFail($report)), $format);
    }

    public function reportPrint(Request $request, SimWorkspace $workspace, int $report): View
    {
        $this->enter($request, $workspace);

        return $this->print(ReportDocument::fromReport(SimReport::query()->findOrFail($report)));
    }

    private function download(ReportDocument $doc, string $format): Response
    {
        return $format === 'csv' ? ReportExporter::csv($doc) : ReportExporter::xlsx($doc);
    }

    private function print(ReportDocument $doc): View
    {
        return view('simulation.print.report', ['doc' => $doc, 'facility' => SimFacility::query()->orderBy('id')->first()]);
    }

    private function type(Request $request): ReportType
    {
        return ReportType::tryFrom((string) $request->query('jenis')) ?? ReportType::Visits;
    }

    /** Saringan dari URL (?dari=&sampai=&unit=&penjamin=), nama parameternya sama dengan halaman Rekap. */
    private function filters(Request $request): ReportFilters
    {
        $date = function (string $key, CarbonImmutable $fallback) use ($request): CarbonImmutable {
            try {
                return CarbonImmutable::createFromFormat('Y-m-d', (string) $request->query($key)) ?: $fallback;
            } catch (Throwable) {
                return $fallback;
            }
        };
        $id = fn (string $key) => ctype_digit((string) $request->query($key)) ? (int) $request->query($key) : null;
        $today = CarbonImmutable::today();

        return new ReportFilters($date('dari', $today->subDays(29)), $date('sampai', $today), $id('unit'), $id('penjamin'));
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(Dashboard::canOpen(), 403, 'Laporan ini untuk Operator Data, Analis, dan Pimpinan.');
    }
}
