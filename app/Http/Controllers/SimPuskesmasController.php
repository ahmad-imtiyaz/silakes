<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Puskesmas\PlanIndex;
use App\Livewire\Simulation\Reports\Recap;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimReport;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceReportTable;
use App\Simulation\Puskesmas\ActivityCalendar;
use App\Simulation\Puskesmas\ActivityRegister;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasReports;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\Puskesmas\TargetRegister;
use App\Simulation\Puskesmas\TargetTable;
use App\Simulation\Puskesmas\VisitRegister;
use App\Simulation\Reports\ReportDocument;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dokumen cetak/ekspor U-06: profil wilayah & tabel sasaran, register kunjungan & rujukan, profil program &
 * kamus indikator, register sasaran & kegiatan, RUK/RPK & kalender, laporan bulanan, profil ringkas, lembar
 * evaluasi & RTL. Semua memuat label DATA SIMULASI.
 */
class SimPuskesmasController
{
    public function profile(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $year = (int) $request->query('tahun', '');
        $year = $year >= 2000 && $year <= 2100 ? $year : (int) now()->year;
        $profile = (array) $facility->profile;

        return view('simulation.print.puskesmas-profile', [
            'facility' => $facility,
            'profile' => $profile,
            'head' => SimEmployee::query()->where('employee_number', (string) ($profile['head_employee'] ?? ''))->first(),
            'regions' => SimRegion::query()->with(['networkUnits' => fn ($q) => $q->orderBy('code')])->orderBy('code')->get(),
            'serviceUnits' => SimServiceUnit::query()->orderBy('code')->get(),
            'table' => TargetTable::for($workspace, $year),
        ]);
    }

    public function services(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace, services: true);
        [$from, $to] = VisitRegister::period((string) $request->query('mulai', ''), (string) $request->query('sampai', ''));
        $unit = (string) $request->query('poli', '');
        $examiner = (string) $request->query('petugas', '');
        $referrals = $request->query('tab') === 'rujukan';
        $visits = $referrals ? collect() : VisitRegister::visits($from, $to, $unit, $examiner, (string) $request->query('status', ''))->get();

        return view('simulation.print.puskesmas-services', [
            'facility' => $facility,
            'referralsOnly' => $referrals,
            'visits' => $visits,
            'referrals' => VisitRegister::referrals($from, $to, $unit, $examiner)->get(),
            'targets' => VisitRegister::targetsByPatient($visits),
            'recorded' => VisitRegister::recordedByVisit($visits),
            'period' => [$from, $to],
            'unit' => ctype_digit($unit) ? SimServiceUnit::query()->find((int) $unit) : null,
            'examiner' => ctype_digit($examiner) ? SimEmployee::query()->find((int) $examiner) : null,
        ]);
    }

    public function program(Request $request, SimWorkspace $workspace, int $program): View
    {
        $facility = $this->enter($request, $workspace);

        return view('simulation.print.puskesmas-program', [
            'facility' => $facility,
            'program' => SimProgram::query()->with(['pic', 'indicators.pic'])->findOrFail($program),
            'regions' => SimRegion::query()->pluck('name', 'id'),
            'settings' => PuskesmasSettings::for($workspace),
        ]);
    }

    public function targets(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $settings = PuskesmasSettings::for($workspace);
        $group = (string) $request->query('kelompok', '');
        $group = $settings->hasTargetGroup($group) ? $group : (string) array_key_first($settings->targetGroups);
        $region = (string) $request->query('desa', '');
        $network = (string) $request->query('posyandu', '');
        $status = (string) $request->query('status', 'aktif');
        $status = array_key_exists($status, TargetRegister::STATUSES) ? $status : 'aktif';

        return view('simulation.print.puskesmas-targets', [
            'facility' => $facility,
            'targets' => TargetRegister::filtered($group, $region, $network, $status)->get(),
            'groupName' => $settings->targetGroupName($group),
            'region' => ctype_digit($region) ? SimRegion::query()->find((int) $region) : null,
            'network' => ctype_digit($network) ? SimNetworkUnit::query()->find((int) $network) : null,
            'statusLabel' => TargetRegister::STATUSES[$status],
        ]);
    }

    public function activities(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $month = ActivityRegister::month((string) $request->query('bulan', ''));
        $program = (string) $request->query('program', '');
        $activities = ActivityRegister::activities($month, $program);

        return view('simulation.print.puskesmas-activities', [
            'facility' => $facility,
            'monthStart' => $month,
            'activities' => $activities,
            'totals' => ActivityRegister::counts($activities),
            'program' => ctype_digit($program) ? SimProgram::query()->find((int) $program) : null,
        ]);
    }

    public function plan(Request $request, SimWorkspace $workspace, int $plan): View
    {
        $facility = $this->enter($request, $workspace);
        $model = SimActivityPlan::query()->with(['program', 'sourcePlan', 'preparer:id,name', 'decider:id,name'])->findOrFail($plan);
        $lines = SimActivityPlanLine::query()->with(['region', 'networkUnit', 'executor', 'rukLine'])->where('sim_activity_plan_id', $model->id)->orderBy('position')->get();

        return view('simulation.print.puskesmas-plan', [
            'facility' => $facility,
            'plan' => $model,
            'lines' => $lines,
            'realized' => SimProgramActivity::query()->whereIn('sim_activity_plan_line_id', $lines->modelKeys())->get()->keyBy('sim_activity_plan_line_id'),
        ]);
    }

    public function calendar(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);
        $month = PlanIndex::calendarMonth((string) $request->query('bulan', ''));
        $program = (string) $request->query('program', '');

        return view('simulation.print.puskesmas-calendar', [
            'facility' => $facility,
            'monthStart' => $month,
            'entries' => ActivityCalendar::month($month, ctype_digit($program) ? (int) $program : null),
            'program' => ctype_digit($program) ? SimProgram::query()->find((int) $program) : null,
        ]);
    }

    public function report(Request $request, SimWorkspace $workspace, int $report): View
    {
        $facility = $this->enter($request, $workspace);

        return view('simulation.print.report', ['doc' => ReportDocument::fromReport($this->programReport($report)), 'facility' => $facility]);
    }

    public function reportExport(Request $request, SimWorkspace $workspace, int $report, string $format): Response
    {
        $this->enter($request, $workspace);
        $doc = ReportDocument::fromReport($this->programReport($report));

        return $format === 'csv' ? ReportExporter::csv($doc) : ReportExporter::xlsx($doc);
    }

    public function summary(Request $request, SimWorkspace $workspace): View
    {
        $facility = $this->enter($request, $workspace);

        return $this->tableView($facility, PuskesmasReports::profile($this->summaryMonth($request)), 'Pengelola Data');
    }

    public function summaryExport(Request $request, SimWorkspace $workspace, string $format): Response
    {
        $this->enter($request, $workspace);

        return $this->export(PuskesmasReports::profile($this->summaryMonth($request)), $format, 'Profil ringkas');
    }

    public function evaluation(Request $request, SimWorkspace $workspace, int $evaluation): View
    {
        $facility = $this->enter($request, $workspace);

        return $this->tableView($facility, PuskesmasReports::evaluation(SimProgramEvaluation::query()->findOrFail($evaluation)), 'Penanggung Jawab Program');
    }

    public function evaluationExport(Request $request, SimWorkspace $workspace, int $evaluation, string $format): Response
    {
        $this->enter($request, $workspace);

        return $this->export(PuskesmasReports::evaluation(SimProgramEvaluation::query()->findOrFail($evaluation)), $format, 'Evaluasi');
    }

    private function programReport(int $report): SimReport
    {
        return SimReport::query()->where('type', ReportType::ProgramCoverage->value)->findOrFail($report);
    }

    /** Bulan profil ringkas: sama dengan saringan halaman Pelaporan (bawaan bulan lalu). */
    private function summaryMonth(Request $request): CarbonImmutable
    {
        return Recap::programFilters((string) $request->query('bulan', ''), '', '')->from;
    }

    private function tableView(SimFacility $facility, FinanceReportTable $table, string $preparer): View
    {
        return view('simulation.print.puskesmas-table', ['facility' => $facility, 'table' => $table, 'preparer' => $preparer]);
    }

    private function export(FinanceReportTable $table, string $format, string $sheet): Response
    {
        return $format === 'csv'
            ? ReportExporter::csvResponse($table->lines(), $table->fileName('csv'))
            : ReportExporter::xlsxResponse($table->lines(), $table->fileName('xlsx'), $sheet, $table->headerIndex());
    }

    private function enter(Request $request, SimWorkspace $workspace, bool $services = false): SimFacility
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));

        return PuskesmasAccess::ensure($services);
    }
}
