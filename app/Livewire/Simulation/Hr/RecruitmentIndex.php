<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Enums\WorkloadAnalysisStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Rekrutmen" (dokumen Bu Arum, pengembangan U-05A: "Rekrutmen"; rancangan 19, ✅ Keputusan 1):
 * daftar permintaan tenaga (PTK-) beserta tahapannya, dan usulan tenaga dari lembar ABK final yang belum
 * dibuatkan permintaan.
 */
class RecruitmentIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenRecruitment(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');
    }

    /** Tampilkan yang menunggu keputusan Pimpinan (tombol di pemberitahuan). */
    public function showWaiting(): void
    {
        $this->status = 'menunggu';
    }

    public function render(): View
    {
        $requests = SimStaffRequest::query()
            ->with(['serviceUnit', 'workloadAnalysis:id,analysis_number'])
            ->withCount([
                'applicants',
                'applicants as passed_count' => fn ($q) => $q->where('admin_status', 'passed'),
                'applicants as hired_count' => fn ($q) => $q->whereNotNull('sim_employee_id'),
            ])
            ->when($this->status === 'menunggu', fn ($q) => $q->whereIn('status', [StaffRequestStatus::Submitted->value, StaffRequestStatus::ResultSubmitted->value]))
            ->when($this->status !== '' && $this->status !== 'menunggu' && StaffRequestStatus::tryFrom($this->status) !== null, fn ($q) => $q->where('status', $this->status))
            ->orderByDesc('id')
            ->get();

        $all = SimStaffRequest::query()->get(['id', 'status', 'sim_workload_analysis_id', 'request_number']);
        $usedBy = $all->whereNotIn('status', [StaffRequestStatus::Rejected, StaffRequestStatus::Cancelled])
            ->whereNotNull('sim_workload_analysis_id')
            ->mapWithKeys(fn (SimStaffRequest $request) => [$request->sim_workload_analysis_id => $request]);

        $proposals = SimWorkloadAnalysis::query()
            ->with('serviceUnit')
            ->where('status', WorkloadAnalysisStatus::Final->value)
            ->where('proposed_change', '>', 0)
            ->orderByDesc('id')
            ->get();

        $canApprove = HrAccess::allows(SimAbility::ApproveHrDecisions);
        $waiting = $all->whereIn('status', [StaffRequestStatus::Submitted, StaffRequestStatus::ResultSubmitted])->count();

        return $this->simView('livewire.simulation.hr.recruitment-index', 'Rekrutmen', [
            'requests' => $requests,
            'proposals' => $proposals,
            'usedBy' => $usedBy,
            'statuses' => StaffRequestStatus::cases(),
            'canManage' => HrAccess::allows(SimAbility::ManageRecruitment),
            'canApprove' => $canApprove,
            'canInterview' => HrAccess::allows(SimAbility::InterviewApplicants),
            'stats' => [
                'open' => $all->where('status', StaffRequestStatus::Open)->count(),
                'waiting' => $waiting,
                'hired' => SimApplicant::query()->whereNotNull('sim_employee_id')->count(),
            ],
        ]);
    }
}
