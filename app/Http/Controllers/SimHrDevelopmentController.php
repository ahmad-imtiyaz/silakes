<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Enums\StaffRequestStatus;
use App\Enums\TrainingResult;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\TrainingIndex;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimTraining;
use App\Models\SimWorkspace;
use App\Simulation\Hr\ApplicantScreening;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\TrainingNeed;
use App\Simulation\Hr\TrainingNeeds;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dokumen cetak U-05A pengembangan (rancangan 19, *Tambahan di luar teks*): permintaan tenaga, berita acara
 * hasil seleksi, lembar orientasi, daftar kebutuhan & jam pelatihan, daftar peserta & hasil pelatihan, dan
 * sertifikat pelatihan bertulisan SIMULASI. Semua memuat label DATA SIMULASI.
 */
class SimHrDevelopmentController
{
    public function staffRequest(Request $request, SimWorkspace $workspace, int $staffRequest): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenRecruitment(), 403, 'Permintaan tenaga untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        $model = SimStaffRequest::query()->with(['serviceUnit', 'jobDescription', 'workloadAnalysis', 'preparer:id,name', 'decider:id,name'])->findOrFail($staffRequest);

        return view('simulation.print.hr-staff-request', [
            'request' => $model,
            'preparerRole' => SimRole::tryFrom((string) $model->preparer_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function selectionResult(Request $request, SimWorkspace $workspace, int $staffRequest, ApplicantScreening $screening): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenRecruitment(), 403, 'Berita acara hasil seleksi untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        $model = SimStaffRequest::query()->with(['serviceUnit', 'resultDecider:id,name'])->findOrFail($staffRequest);
        abort_unless(in_array($model->status, [StaffRequestStatus::ResultSubmitted, StaffRequestStatus::Completed], true), 404, 'Hasil seleksi belum diajukan.');

        $applicants = $model->applicants()->with(['employee', 'interviewer:id,name'])->get();

        return view('simulation.print.hr-selection-result', [
            'request' => $model,
            'applicants' => $applicants->sortBy([fn ($a, $b) => ($a->rank ?? 999) <=> ($b->rank ?? 999), fn ($a, $b) => $a->applicant_code <=> $b->applicant_code])->values(),
            'unmet' => $applicants->mapWithKeys(fn ($a) => [$a->id => $screening->unmet($a->admin_checks ?: $screening->checks($a, $model))]),
            'interviewers' => $applicants->pluck('interviewer.name')->filter()->unique()->implode(', '),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function orientation(Request $request, SimWorkspace $workspace, int $orientation): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Lembar orientasi untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        $model = SimOrientation::query()->with(['employee.serviceUnit', 'mentor', 'items.doer:id,name', 'completer:id,name'])->findOrFail($orientation);

        return view('simulation.print.hr-orientation', [
            'orientation' => $model,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function trainingNeeds(Request $request, SimWorkspace $workspace, TrainingNeeds $needs): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Kebutuhan pelatihan untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        $unit = (string) $request->query('unit', '');
        $all = $needs->all($workspace);

        return view('simulation.print.hr-training-needs', [
            'needs' => ctype_digit($unit) ? $all->filter(fn (TrainingNeed $need) => $need->employee->sim_service_unit_id === (int) $unit)->values() : $all,
            'hours' => TrainingIndex::hourRows($workspace, $unit),
            'target' => HrDevelopmentSettings::for($workspace)->trainingHoursTarget,
            'unit' => ctype_digit($unit) ? SimServiceUnit::query()->find((int) $unit) : null,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function training(Request $request, SimWorkspace $workspace, int $training): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Daftar peserta pelatihan untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        return view('simulation.print.hr-training', [
            'training' => $this->trainingWithParticipants($training),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function certificates(Request $request, SimWorkspace $workspace, int $training): View
    {
        $this->enter($request, $workspace);
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Sertifikat pelatihan untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        $model = $this->trainingWithParticipants($training);
        $passed = $model->participants->filter(fn ($p) => $p->result === TrainingResult::Passed && $p->certificate !== null)->values();
        abort_if($passed->isEmpty(), 404, 'Belum ada sertifikat dari pelatihan ini.');

        return view('simulation.print.hr-training-certificates', [
            'training' => $model,
            'participants' => $passed,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    private function trainingWithParticipants(int $training): SimTraining
    {
        return SimTraining::query()->with(['participants.employee.serviceUnit', 'participants.certificate', 'preparer:id,name', 'decider:id,name', 'completer:id,name'])->findOrFail($training);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
    }
}
