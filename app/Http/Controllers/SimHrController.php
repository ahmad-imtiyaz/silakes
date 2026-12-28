<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeDocumentType;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\DocumentIndex;
use App\Livewire\Simulation\Hr\EmployeeIndex;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\Hr\StaffCounter;
use App\Simulation\Hr\WorkloadCalculator;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dokumen cetak U-05A: daftar pegawai per unit, uraian jabatan, lembar perhitungan & usulan tenaga (ABK),
 * register dokumen & daftar pengingat. Semua memuat label DATA SIMULASI.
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

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
    }
}
