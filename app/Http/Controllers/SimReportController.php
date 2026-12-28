<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Livewire\Simulation\Reports\Recap;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Reports\ImportDataExporter;
use App\Simulation\Reports\ImportStats;
use App\Simulation\Reports\ReportDocument;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\Reports\ReportFilters;
use App\Simulation\SimGate;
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

        return $this->download($this->adhoc($request), $format);
    }

    public function recapPrint(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);

        return $this->print($this->adhoc($request));
    }

    /** Rekap yang belum disimpan; jenis rekap yang tidak ada di data impor ditolak. */
    private function adhoc(Request $request): ReportDocument
    {
        $type = $this->type($request);
        $filters = $type === ReportType::ProgramCoverage
            ? Recap::programFilters((string) $request->query('bulan'), (string) $request->query('indikator'), (string) $request->query('desa'))
            : $this->filters($request);
        abort_if($filters->fromImport() && ! $type->supportsImport(), 422, ReportType::IMPORT_UNSUPPORTED);

        return ReportDocument::adhoc($type, $filters);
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

    /**
     * Ekspor data di halaman Data Sumber (sumber impor): baris yang dihitung, saringan sama dengan rekap.
     * Hanya Operator Data, Analis, dan dosen (data tingkat pasien).
     */
    public function sourceExport(Request $request, SimWorkspace $workspace, string $format): Response
    {
        $this->enter($request, $workspace);
        abort_unless(
            app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewSourceData),
            403,
            'Ekspor data hanya untuk Operator Data dan Analis. Pimpinan melihat angka agregat.',
        );

        $stats = new ImportStats($this->filters($request));
        abort_if($stats->import() === null, 404, 'Pilih impor yang sudah final sebagai sumber data.');

        return $format === 'csv' ? ImportDataExporter::csv($stats) : ImportDataExporter::xlsx($stats);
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

    /** Saringan dari URL (?dari=&sampai=&unit=&penjamin=&sumber=), nama parameternya sama dengan halaman Rekap. */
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

        return new ReportFilters($date('dari', $today->subDays(29)), $date('sampai', $today), $id('unit'), $id('penjamin'), $id('sumber'));
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(Dashboard::canOpen(), 403, 'Laporan ini untuk Operator Data, Analis, dan Pimpinan.');
    }
}
