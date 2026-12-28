<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeDocumentType;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\AttendanceIndex;
use App\Livewire\Simulation\Hr\DocumentIndex;
use App\Livewire\Simulation\Hr\EmployeeIndex;
use App\Livewire\Simulation\Hr\ScheduleIndex;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceReportTable;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrReports;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\Hr\ScheduleBoard;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dokumen cetak U-05A: daftar pegawai per unit, uraian jabatan, lembar perhitungan & usulan tenaga (ABK),
 * register dokumen & daftar pengingat, jadwal dinas & daftar kekosongan, rekap hadir/cuti/lembur (+ ekspor),
 * bukti rekap lembur yang diteruskan ke keuangan, dan laporan SDM per periode (+ ekspor).
 * Semua memuat label DATA SIMULASI.
 */
class SimHrController
{
    public function employees(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpen(), 403, 'Daftar pegawai untuk Bagian SDM dan Kepala Unit (U-05A).');

        $unit = (string) $request->query('unit', '');
        $status = (string) $request->query('status', '');

        return view('simulation.print.hr-employees', [
            'groups' => EmployeeIndex::filtered('', $unit, '', $status)->get()->groupBy(fn ($employee) => (int) $employee->sim_service_unit_id),
            'unit' => ctype_digit($unit) ? SimServiceUnit::query()->find((int) $unit) : null,
            'status' => $status,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function job(Request $request, SimWorkspace $workspace, int $job, JobDescriptionVersions $versions): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenPlanning(), 403, 'Uraian jabatan untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        $model = SimJobDescription::query()->with(['serviceUnit', 'preparer:id,name', 'decider:id,name'])->findOrFail($job);

        return view('simulation.print.hr-job-description', [
            'job' => $model,
            'state' => $versions->states(collect([$model]))[$model->id] ?? null,
            'preparerRole' => SimRole::tryFrom((string) $model->preparer_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function workload(Request $request, SimWorkspace $workspace, int $analysis, WorkloadCalculator $calculator, StaffCounter $staff): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenPlanning(), 403, 'Lembar ABK untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        $model = SimWorkloadAnalysis::query()->with(['activities', 'serviceUnit', 'preparer:id,name', 'finalizer:id,name'])->findOrFail($analysis);

        try {
            $result = $calculator->forAnalysis($model);
        } catch (BusinessRuleException) {
            $result = null;
        }

        $available = $model->isDraft() ? $staff->available($model->sim_service_unit_id, $model->profession) : (int) $model->available_staff;
        $suggested = $result?->suggestedChange($available);

        return view('simulation.print.hr-workload', [
            'analysis' => $model,
            'result' => $result,
            'available' => $available,
            'proposed' => $model->isDraft() ? ($model->proposed_change ?? $suggested) : $model->proposed_change,
            'preparerRole' => SimRole::tryFrom((string) $model->preparer_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function documents(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpen(), 403, 'Register dokumen untuk Bagian SDM dan Kepala Unit (U-05A).');

        $filter = array_key_exists((string) $request->query('saringan'), DocumentIndex::FILTERS) ? (string) $request->query('saringan') : 'semua';
        $unit = (string) $request->query('unit', '');
        $type = EmployeeDocumentType::tryFrom((string) $request->query('jenis'))->value ?? '';
        $settings = HrSettings::for($workspace);

        return view('simulation.print.hr-documents', [
            'filter' => $filter,
            'title' => DocumentIndex::FILTERS[$filter],
            'result' => $filter === 'wajib' ? null : DocumentIndex::documents($filter, $settings->reminderDays, '', $unit, $type),
            'missing' => $filter === 'wajib' ? DocumentIndex::missing($settings, '', $unit) : null,
            'unit' => ctype_digit($unit) ? SimServiceUnit::query()->find((int) $unit) : null,
            'type' => EmployeeDocumentType::tryFrom($type),
            'settings' => $settings,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function schedule(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenSchedule(), 403, 'Jadwal dinas untuk Bagian SDM, Kepala Unit, dan Pegawai (U-05A).');

        $start = ScheduleIndex::weekStart((string) $request->query('minggu', ''));
        $end = $start->addDays(6);
        $unitParam = (string) $request->query('unit', '');
        $unit = ctype_digit($unitParam) ? ScheduleIndex::units()->firstWhere('id', (int) $unitParam) : null;
        $vacancyList = $request->query('jenis') === 'kekosongan' || $unit === null;
        $board = ScheduleBoard::load($start, $end, HrSettings::for($workspace));

        return view('simulation.print.hr-schedule', [
            'board' => $board,
            'unit' => $unit,
            'start' => $start,
            'end' => $end,
            'days' => collect(range(0, 6))->map(fn (int $i) => $start->addDays($i)),
            'vacancyList' => $vacancyList,
            'vacancies' => $board->vacancies($unit?->id),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function attendance(Request $request, SimWorkspace $workspace, HrReports $reports): View
    {
        return $this->reportView($this->attendanceTable($request, $workspace, $reports), ['Disusun', '(.................................)', 'Bagian SDM']);
    }

    public function attendanceExport(Request $request, SimWorkspace $workspace, string $format, HrReports $reports): Response
    {
        return $this->export($this->attendanceTable($request, $workspace, $reports), $format, 'Rekap SDM');
    }

    public function overtimeRecap(Request $request, SimWorkspace $workspace, int $recap): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenAttendance(), 403, 'Rekap lembur untuk Bagian SDM, Kepala Unit, dan Pegawai (U-05A).');

        $model = SimOvertimeRecap::query()->with(['forwarder:id,name', 'requests.employee'])->findOrFail($recap);

        return view('simulation.print.hr-overtime-recap', [
            'recap' => $model,
            'forwarderRole' => SimRole::tryFrom((string) $model->forwarder_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function report(Request $request, SimWorkspace $workspace, HrReports $reports): View
    {
        return $this->reportView($this->monthlyTable($request, $workspace, $reports), ['Disusun', '(.................................)', 'Bagian SDM']);
    }

    public function reportExport(Request $request, SimWorkspace $workspace, string $format, HrReports $reports): Response
    {
        return $this->export($this->monthlyTable($request, $workspace, $reports), $format, 'Laporan SDM');
    }

    private function attendanceTable(Request $request, SimWorkspace $workspace, HrReports $reports): FinanceReportTable
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenAttendance(), 403, 'Rekap hadir, cuti, dan lembur untuk Bagian SDM, Kepala Unit, dan Pegawai (U-05A).');

        [$from, $to] = AttendanceIndex::resolvePeriod((string) $request->query('mulai', ''), (string) $request->query('sampai', ''));
        $unit = (string) $request->query('unit', '');

        return $reports->attendance($from, $to, HrSettings::for($workspace), ctype_digit($unit) ? (int) $unit : null);
    }

    private function monthlyTable(Request $request, SimWorkspace $workspace, HrReports $reports): FinanceReportTable
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenDashboard(), 403, 'Laporan SDM untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        return $reports->monthly(AttendanceIndex::resolveMonth((string) $request->query('bulan', '')), HrSettings::for($workspace));
    }

    /**
     * @param  array{0: string, 1: string, 2: string}|null  $signers
     */
    private function reportView(FinanceReportTable $table, ?array $signers = null): View
    {
        return view('simulation.print.hr-report', [
            'table' => $table,
            'signers' => $signers,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    private function export(FinanceReportTable $table, string $format, string $sheet): Response
    {
        return $format === 'csv'
            ? ReportExporter::csvResponse($table->lines(), $table->fileName('csv'))
            : ReportExporter::xlsxResponse($table->lines(), $table->fileName('xlsx'), $sheet, $table->headerIndex());
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
    }
}
