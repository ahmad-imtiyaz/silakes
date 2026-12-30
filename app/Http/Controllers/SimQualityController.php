<?php

namespace App\Http\Controllers;

use App\Enums\QualityPeriodType;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\DashboardIndex;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\SimWorkspace;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityDashboard;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\Quality\QualityReports;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetakan & ekspor U-04 bagian indikator (rancangan 21, *Cetakan & ekspor*): kamus indikator, lembar
 * indikator + grafik + analisis tren, rekap Dashboard Mutu, master format Bu Arum, dan daftar pengukuran.
 */
class SimQualityController
{
    public function dictionary(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $activeOnly = $request->query('semua') === null;

        return view('simulation.print.quality-dictionary', [
            'facility' => $facility,
            'activeOnly' => $activeOnly,
            'indicators' => SimQualityIndicator::query()->with(['unit', 'pic'])
                ->when($activeOnly, fn ($q) => $q->where('is_active', true))
                ->orderBy('position')->orderBy('code')->get(),
        ]);
    }

    public function indicator(Request $request, SimWorkspace $workspace, int $indicator, QualityDashboard $dashboard): View
    {
        $facility = $this->enter($request, $workspace);
        $model = SimQualityIndicator::query()->with(['unit', 'pic', 'measurements.unit', 'trendNotes.author:id,name'])->findOrFail($indicator);
        $status = $dashboard->status($model, QualityDashboard::lastFinished($model->period_type));

        return view('simulation.print.quality-indicator', [
            'facility' => $facility,
            'indicator' => $model,
            'status' => $status,
            'measurements' => $model->measurements->sortByDesc(fn (SimQualityMeasurement $m) => $m->period_start->toDateString().'-'.$m->unit->name)->values()->take(60),
        ]);
    }

    public function dashboard(Request $request, SimWorkspace $workspace, QualityDashboard $dashboard): View
    {
        $facility = $this->enter($request, $workspace, dashboard: true);
        $statuses = $dashboard->indicators();

        return view('simulation.print.quality-dashboard', [
            'facility' => $facility,
            'statuses' => $statuses,
            'tally' => QualityDashboard::tally($statuses),
            'units' => DashboardIndex::byUnit($statuses),
            'periodLabel' => QualityDashboard::lastFinished(QualityPeriodType::Monthly)->label(),
        ]);
    }

    public function masterExport(Request $request, SimWorkspace $workspace, string $format): Response
    {
        $this->enter($request, $workspace);
        $name = 'master-indikator-mutu-'.now()->format('Ymd-His');

        return $format === 'csv' ? QualityReports::masterCsv("{$name}.csv") : QualityReports::masterXlsx("{$name}.xlsx");
    }

    public function measurementsExport(Request $request, SimWorkspace $workspace, string $format): Response
    {
        $this->enter($request, $workspace);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) === 1
            ? QualityPeriod::containing(QualityPeriodType::Monthly, CarbonImmutable::parse($request->query('bulan').'-01'))
            : QualityDashboard::lastFinished(QualityPeriodType::Monthly);
        $semester = preg_match('/^\d{4}-\d{2}-01$/', (string) $request->query('semester')) === 1
            ? QualityPeriod::containing(QualityPeriodType::Semester, CarbonImmutable::parse((string) $request->query('semester')))
            : QualityDashboard::lastFinished(QualityPeriodType::Semester);

        $lines = QualityReports::measurementLines(QualityReports::measurements($month, $semester), "Pengukuran indikator mutu {$month->label()} (bulanan) dan {$semester->label()} (semesteran)");
        $name = 'pengukuran-mutu-'.$month->start->format('Y-m').'-'.now()->format('Ymd-His');

        return $format === 'csv'
            ? ReportExporter::csvResponse($lines, "{$name}.csv")
            : ReportExporter::xlsxResponse($lines, "{$name}.xlsx", 'Pengukuran', 3);
    }

    private function enter(Request $request, SimWorkspace $workspace, bool $dashboard = false): SimFacility
    {
        $user = $request->user();
        abort_if($user === null, 403);
        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));

        return QualityAccess::ensure($dashboard);
    }
}
