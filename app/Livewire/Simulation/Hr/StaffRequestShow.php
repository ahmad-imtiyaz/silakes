<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\CancelStaffRequest;
use App\Actions\Simulation\Hr\DecideSelectionResult;
use App\Actions\Simulation\Hr\DecideStaffRequest;
use App\Actions\Simulation\Hr\SaveStaffRequest;
use App\Actions\Simulation\Hr\ScoreInterview;
use App\Actions\Simulation\Hr\ScreenApplicant;
use App\Actions\Simulation\Hr\SubmitSelectionResult;
use App\Actions\Simulation\Hr\SubmitStaffRequest;
use App\Enums\ApplicantAdminStatus;
use App\Enums\EducationLevel;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\StaffRequestStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Models\SimWorkspace;
use App\Simulation\Hr\ApplicantScreening;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\SelectionRanking;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Satu permintaan tenaga (PTK-): formulir draf (dari lembar ABK final atau manual), ajukan → Pimpinan
 * menyetujui (lowongan dibuka, lamaran paket masuk) atau menolak; lalu seleksi administrasi (Bagian SDM),
 * wawancara (Kepala Unit), peringkat berbobot, hasil seleksi diajukan → disetujui Pimpinan → pegawai baru.
 * Rancangan 19, A. Rekrutmen.
 */
class StaffRequestShow extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['lamaran' => 'Lamaran & seleksi administrasi', 'wawancara' => 'Wawancara', 'hasil' => 'Hasil seleksi'];

    #[Locked]
    public ?int $requestId = null;

    #[Locked]
    public ?int $workloadId = null;

    #[Url(as: 'tab')]
    public string $tab = 'lamaran';

    /** Lembar ABK asal (tautan "Susun permintaan tenaga" / "Buat permintaan tenaga"). */
    #[Url(as: 'abk')]
    public string $fromWorkload = '';

    public string $unit = '';

    public string $profession = '';

    public string $position = '';

    public string $quantity = '1';

    public string $reason = '';

    public string $educationLevel = '';

    public string $educationFields = '';

    public string $minExperience = '0';

    public string $testWeight = '';

    public string $passScore = '';

    public string $decisionNote = '';

    #[Locked]
    public ?int $applicantId = null;

    public string $screenDecision = '';

    public string $screenNote = '';

    public string $interviewScore = '';

    public string $interviewNote = '';

    public string $startWorkOn = '';

    public function mount(SimWorkspace $workspace, ?int $staffRequest = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenRecruitment(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        if ($staffRequest !== null) {
            $this->requestId = SimStaffRequest::query()->findOrFail($staffRequest)->id;
            $this->fillFromRequest();

            if (! array_key_exists($this->tab, self::TABS)) {
                $this->tab = 'lamaran';
            }

            return;
        }

        abort_unless(HrAccess::allows(SimAbility::ManageRecruitment), 403, 'Permintaan tenaga disusun oleh Bagian SDM.');

        if (ctype_digit($this->fromWorkload)) {
            $analysis = SimWorkloadAnalysis::query()->with('serviceUnit')->findOrFail((int) $this->fromWorkload);
            $defaults = $this->attempt(fn () => app(SaveStaffRequest::class)->defaultsFromWorkload($analysis));

            if (is_array($defaults)) {
                $this->workloadId = $analysis->id;
                $this->fillFromDefaults($defaults);

                return;
            }
        }

        $settings = HrDevelopmentSettings::for($workspace);
        $this->testWeight = (string) $settings->testWeight;
        $this->passScore = (string) $settings->passScore;
    }

    /**
     * @param  array<string, mixed>  $defaults
     */
    private function fillFromDefaults(array $defaults): void
    {
        $this->unit = (string) ($defaults['unit'] ?? $this->unit);
        $this->profession = (string) ($defaults['profession'] ?? $this->profession);
        $this->position = (string) ($defaults['position'] ?? $this->position);
        if (array_key_exists('quantity', $defaults)) {
            $this->quantity = (string) $defaults['quantity'];
        }
        if (array_key_exists('reason', $defaults)) {
            $this->reason = (string) $defaults['reason'];
        }
        $this->educationLevel = (string) $defaults['education_level'];
        $this->educationFields = (string) $defaults['education_fields'];
        $this->minExperience = (string) $defaults['min_experience_years'];
        $this->testWeight = (string) $defaults['test_weight'];
        $this->passScore = (string) $defaults['pass_score'];
    }

    private function fillFromRequest(): void
    {
        $request = $this->staffRequest();
        $requirements = (array) $request->requirements;

        $this->workloadId = $request->sim_workload_analysis_id;
        $this->unit = (string) $request->sim_service_unit_id;
        $this->profession = $request->profession;
        $this->position = $request->position;
        $this->quantity = (string) $request->quantity;
        $this->reason = $request->reason;
        $this->educationLevel = (string) ($requirements['education_level'] ?? '');
        $this->educationFields = implode("\n", (array) ($requirements['education_fields'] ?? []));
        $this->minExperience = (string) ($requirements['min_experience_years'] ?? 0);
        $this->testWeight = (string) (float) $request->test_weight;
        $this->passScore = (string) (float) $request->pass_score;
        $this->startWorkOn = $request->start_work_on?->toDateString() ?? now()->toDateString();
    }

    /** Profesi diganti pada permintaan manual: syarat bawaan paket untuk profesi itu dimuat ulang. */
    public function updatedProfession(SaveStaffRequest $save): void
    {
        if ($this->workloadId !== null || $this->profession === '') {
            return;
        }

        $this->fillFromDefaults($save->defaults($this->profession, ctype_digit($this->unit) ? (int) $this->unit : null));
    }

    public function updatedUnit(SaveStaffRequest $save): void
    {
        if ($this->workloadId !== null || $this->profession === '' || ! ctype_digit($this->unit)) {
            return;
        }

        $suggested = $save->defaults($this->profession, (int) $this->unit)['position'] ?? null;
        if ($suggested !== null) {
            $this->position = $suggested;
        }
    }

    public function save(SaveStaffRequest $save): void
    {
        $request = $this->persist($save);

        if ($request instanceof SimStaffRequest) {
            Flux::toast("Permintaan tenaga {$request->request_number} disimpan sebagai draf.", variant: 'success');

            if ($this->requestId === null) {
                $this->redirectRoute('sim.hr.staff-request', [$this->workspace, $request->id], navigate: true);
            }
        }
    }

    public function submit(SaveStaffRequest $save, SubmitStaffRequest $submit): void
    {
        $request = $this->persist($save);

        if (! $request instanceof SimStaffRequest) {
            return;
        }

        if ($this->attempt(fn () => $submit->handle($request)) instanceof SimStaffRequest) {
            Flux::toast("Permintaan tenaga {$request->request_number} diajukan ke Pimpinan.", variant: 'success');
        }

        if ($this->requestId === null) {
            $this->redirectRoute('sim.hr.staff-request', [$this->workspace, $request->id], navigate: true);
        }
    }

    private function persist(SaveStaffRequest $save): ?SimStaffRequest
    {
        $this->validate([
            'unit' => [$this->workloadId === null ? 'required' : 'nullable', 'integer'],
            'profession' => [$this->workloadId === null ? 'required' : 'nullable', 'string', 'max:60'],
            'position' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.SaveStaffRequest::MAX_QUANTITY],
            'reason' => ['nullable', 'string', 'max:2000'],
            'educationLevel' => ['required', 'string'],
            'educationFields' => ['nullable', 'string', 'max:2000'],
            'minExperience' => ['required', 'integer', 'min:0', 'max:40'],
            'testWeight' => ['required', 'numeric', 'min:0', 'max:100'],
            'passScore' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [], [
            'unit' => 'unit', 'profession' => 'profesi', 'position' => 'jabatan', 'quantity' => 'jumlah tenaga', 'reason' => 'alasan',
            'educationLevel' => 'pendidikan minimal', 'educationFields' => 'bidang pendidikan', 'minExperience' => 'pengalaman minimal',
            'testWeight' => 'bobot tes', 'passScore' => 'nilai minimal',
        ]);

        return $this->attempt(fn () => $save->handle([
            'workload_analysis' => $this->workloadId,
            'unit' => $this->unit,
            'profession' => $this->profession,
            'position' => $this->position,
            'quantity' => $this->quantity,
            'reason' => $this->reason,
            'education_level' => $this->educationLevel,
            'education_fields' => $this->educationFields,
            'min_experience_years' => $this->minExperience,
            'test_weight' => $this->testWeight,
            'pass_score' => $this->passScore,
        ], $this->requestId !== null ? $this->staffRequest() : null));
    }

    public function openDecision(string $modal): void
    {
        if (! in_array($modal, ['approve-request', 'reject-request', 'cancel-request', 'approve-result', 'return-result'], true)) {
            return;
        }

        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($modal)->show();
    }

    public function approve(DecideStaffRequest $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $request = $this->attempt(fn () => $decide->approve($this->staffRequest(), $this->decisionNote));
        if ($request instanceof SimStaffRequest) {
            Flux::modal('approve-request')->close();
            $count = $request->applicants()->count();
            Flux::toast("Permintaan tenaga disetujui. Lowongan dibuka dan {$count} lamaran fiktif masuk.", variant: 'success');
            $this->tab = 'lamaran';
        }
    }

    public function reject(DecideStaffRequest $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->staffRequest(), $this->decisionNote)) instanceof SimStaffRequest) {
            Flux::modal('reject-request')->close();
            Flux::toast('Permintaan tenaga ditolak.', variant: 'success');
        }
    }

    public function cancel(CancelStaffRequest $cancel): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan pembatalan']);

        if ($this->attempt(fn () => $cancel->handle($this->staffRequest(), $this->decisionNote)) instanceof SimStaffRequest) {
            Flux::modal('cancel-request')->close();
            Flux::toast('Permintaan tenaga dibatalkan.', variant: 'success');
        }
    }

    public function openScreen(int $applicant): void
    {
        $model = $this->applicant($applicant);
        $this->resetValidation();
        $this->applicantId = $model->id;
        $this->screenDecision = match ($model->admin_status) {
            ApplicantAdminStatus::Passed => 'passed',
            ApplicantAdminStatus::Failed => 'failed',
            default => '',
        };
        $this->screenNote = (string) $model->admin_note;
        Flux::modal('screen-applicant')->show();
    }

    public function screen(ScreenApplicant $screen): void
    {
        $this->validate([
            'screenDecision' => ['required', 'in:passed,failed'],
            'screenNote' => ['nullable', 'string', 'max:500'],
        ], [], ['screenDecision' => 'keputusan seleksi administrasi', 'screenNote' => 'alasan']);

        $applicant = $this->attempt(fn () => $screen->handle($this->applicant((int) $this->applicantId), $this->screenDecision === 'passed', $this->screenNote));
        if ($applicant instanceof SimApplicant) {
            Flux::modal('screen-applicant')->close();
            Flux::toast("{$applicant->applicant_code} {$applicant->name}: {$applicant->admin_status->label()}.", variant: 'success');
        }
    }

    public function openInterview(int $applicant): void
    {
        $model = $this->applicant($applicant);
        $this->resetValidation();
        $this->applicantId = $model->id;
        $this->interviewScore = $model->interview_score !== null ? (string) (float) $model->interview_score : '';
        $this->interviewNote = (string) $model->interview_note;
        Flux::modal('interview-applicant')->show();
    }

    public function interview(ScoreInterview $score): void
    {
        $this->validate([
            'interviewScore' => ['required', 'numeric', 'min:0', 'max:100'],
            'interviewNote' => ['nullable', 'string', 'max:500'],
        ], [], ['interviewScore' => 'nilai wawancara', 'interviewNote' => 'catatan wawancara']);

        $applicant = $this->attempt(fn () => $score->handle($this->applicant((int) $this->applicantId), $this->interviewScore, $this->interviewNote));
        if ($applicant instanceof SimApplicant) {
            Flux::modal('interview-applicant')->close();
            Flux::toast("Nilai wawancara {$applicant->applicant_code} {$applicant->name} disimpan: ".angka($applicant->interview_score).'.', variant: 'success');
        }
    }

    public function openSubmitResult(): void
    {
        $this->resetValidation();
        $this->startWorkOn = $this->startWorkOn !== '' ? $this->startWorkOn : now()->toDateString();
        Flux::modal('submit-result')->show();
    }

    public function submitResult(SubmitSelectionResult $submit): void
    {
        $this->validate(['startWorkOn' => ['required', 'date_format:Y-m-d']], [], ['startWorkOn' => 'tanggal mulai kerja']);

        if ($this->attempt(fn () => $submit->handle($this->staffRequest(), $this->startWorkOn)) instanceof SimStaffRequest) {
            Flux::modal('submit-result')->close();
            Flux::toast('Hasil seleksi diajukan ke Pimpinan. Nilai dan peringkat dibekukan.', variant: 'success');
            $this->tab = 'hasil';
        }
    }

    public function approveResult(DecideSelectionResult $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $request = $this->attempt(fn () => $decide->approve($this->staffRequest(), $this->decisionNote));
        if ($request instanceof SimStaffRequest) {
            Flux::modal('approve-result')->close();
            $hired = $request->applicants()->whereNotNull('sim_employee_id')->count();
            Flux::toast("Hasil seleksi disetujui. {$hired} pelamar menjadi pegawai baru beserta program orientasinya.", variant: 'success');
            $this->tab = 'hasil';
        }
    }

    public function returnResult(DecideSelectionResult $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan pengembalian']);

        if ($this->attempt(fn () => $decide->reject($this->staffRequest(), $this->decisionNote)) instanceof SimStaffRequest) {
            Flux::modal('return-result')->close();
            Flux::toast('Hasil seleksi dikembalikan ke Bagian SDM. Lowongan dibuka lagi.', variant: 'success');
        }
    }

    private function staffRequest(): SimStaffRequest
    {
        return SimStaffRequest::query()
            ->with(['serviceUnit', 'jobDescription', 'workloadAnalysis.serviceUnit', 'preparer:id,name', 'decider:id,name', 'resultDecider:id,name'])
            ->findOrFail($this->requestId);
    }

    private function applicant(int $id): SimApplicant
    {
        return SimApplicant::query()->where('sim_staff_request_id', $this->requestId)->findOrFail($id);
    }

    public function render(ApplicantScreening $screening, SelectionRanking $ranking, SaveStaffRequest $save): View
    {
        $request = $this->requestId !== null ? $this->staffRequest() : null;
        $status = $request?->status;
        $canManage = HrAccess::allows(SimAbility::ManageRecruitment);
        $canApprove = HrAccess::allows(SimAbility::ApproveHrDecisions);
        $canEdit = $canManage && ($request === null || $request->isDraft());

        $applicants = $request !== null ? $request->applicants()->with(['employee', 'screener:id,name', 'interviewer:id,name'])->get() : collect();
        $checks = $applicants->mapWithKeys(fn (SimApplicant $applicant) => [$applicant->id => $applicant->admin_checks ?: $screening->checks($applicant, $request)]);
        $live = $status === StaffRequestStatus::Open ? $ranking->rank($request, $applicants) : [];

        $workload = $this->workloadId !== null ? SimWorkloadAnalysis::query()->with('serviceUnit')->find($this->workloadId) : null;
        $jobDescription = match (true) {
            $request !== null && ! $request->isDraft() => $request->jobDescription,
            $this->position !== '' && ctype_digit($this->unit) => $save->currentJobDescription($this->position, (int) $this->unit),
            default => null,
        };

        $selected = $this->applicantId !== null ? $applicants->firstWhere('id', $this->applicantId) : null;

        return $this->simView('livewire.simulation.hr.staff-request-show', $request ? 'Permintaan Tenaga '.$request->request_number : 'Susun permintaan tenaga', [
            'request' => $request,
            'workload' => $workload,
            'jobDescription' => $jobDescription,
            'applicants' => $applicants,
            'checks' => $checks,
            'live' => $live,
            'selected' => $selected,
            'selectedChecks' => $selected !== null ? $checks[$selected->id] : [],
            'tabs' => self::TABS,
            'showTabs' => in_array($status, [StaffRequestStatus::Open, StaffRequestStatus::ResultSubmitted, StaffRequestStatus::Completed], true),
            'canEdit' => $canEdit,
            'canCancel' => $canManage && in_array($status, [StaffRequestStatus::Draft, StaffRequestStatus::Submitted], true),
            'canDecide' => $canApprove && $status === StaffRequestStatus::Submitted,
            'canScreen' => $canManage && $status === StaffRequestStatus::Open,
            'canInterview' => HrAccess::allows(SimAbility::InterviewApplicants) && $status === StaffRequestStatus::Open,
            'canSubmitResult' => $canManage && $status === StaffRequestStatus::Open,
            'canDecideResult' => $canApprove && $status === StaffRequestStatus::ResultSubmitted,
            'units' => SimServiceUnit::query()->orderBy('code')->get(),
            'professions' => HrSettings::for($this->workspace)->professionNames(),
            'levels' => EducationLevel::cases(),
            'requiresLicense' => $this->profession !== '' && HrSettings::for($this->workspace)->requiresLicense($this->profession),
            'orientations' => $request !== null
                ? SimOrientation::query()->whereIn('sim_employee_id', $applicants->pluck('sim_employee_id')->filter())->get()->keyBy('sim_employee_id')
                : collect(),
            'preparerRole' => $request !== null ? SimRole::tryFrom((string) $request->preparer_sim_role)?->label() : null,
            'nextStep' => match ($status) {
                null => $this->workloadId !== null
                    ? 'Unit, profesi, dan jumlah terisi dari usulan lembar ABK. Periksa jabatan, syarat administrasi, dan bobot seleksi, lalu simpan atau ajukan ke Pimpinan.'
                    : 'Permintaan manual (tanpa lembar ABK) wajib beralasan, mis. menggantikan pegawai yang keluar. Isi unit, profesi, jabatan, jumlah, dan syarat, lalu ajukan ke Pimpinan.',
                StaffRequestStatus::Draft => 'Draf. Jabatan harus punya uraian jabatan yang disetujui dan sedang berlaku sebelum diajukan ke Pimpinan.',
                StaffRequestStatus::Submitted => 'Menunggu persetujuan Pimpinan. Setelah disetujui, lowongan dibuka dan lamaran fiktif dari paket data masuk.',
                StaffRequestStatus::Rejected => 'Ditolak Pimpinan. Susun permintaan baru bila masih dibutuhkan.',
                StaffRequestStatus::Cancelled => 'Dibatalkan Bagian SDM.',
                StaffRequestStatus::Open => 'Lowongan dibuka. Bagian SDM memutuskan seleksi administrasi, Kepala Unit mengisi nilai wawancara pelamar yang lolos, lalu Bagian SDM mengajukan hasil seleksi.',
                StaffRequestStatus::ResultSubmitted => 'Hasil seleksi menunggu persetujuan Pimpinan. Nilai akhir, peringkat, dan keputusan sudah dibekukan.',
                StaffRequestStatus::Completed => 'Selesai. Pelamar yang diterima sudah tercatat sebagai pegawai baru (kontrak) dan program orientasinya sudah dibuat.',
            },
        ]);
    }
}
