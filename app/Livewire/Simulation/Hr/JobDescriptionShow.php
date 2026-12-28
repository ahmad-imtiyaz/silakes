<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\DecideJobDescription;
use App\Actions\Simulation\Hr\SaveJobDescription;
use App\Actions\Simulation\Hr\SubmitJobDescription;
use App\Enums\JobDescriptionStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\JobDescriptionVersions;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu uraian jabatan: formulir enam bagian + tanggal berlaku (Bagian SDM), ajukan, setujui/tolak
 * (Pimpinan), versi baru dari uraian yang sudah disetujui, dan riwayat versi. Halaman yang sama dipakai
 * untuk menyusun uraian baru (tanpa nomor).
 */
class JobDescriptionShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $jobId = null;

    public string $position = '';

    public string $unit = '';

    public string $purpose = '';

    public string $duties = '';

    public string $responsibilities = '';

    public string $outputs = '';

    public string $competencies = '';

    public string $qualifications = '';

    public string $effectiveFrom = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, ?int $job = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenPlanning(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');

        if ($job !== null) {
            $this->jobId = SimJobDescription::query()->findOrFail($job)->id;
            $this->fillForm();

            return;
        }

        abort_unless(HrAccess::allows(SimAbility::ManageJobDescriptions), 403, 'Uraian jabatan disusun oleh Bagian SDM.');
        $this->effectiveFrom = now()->toDateString();
    }

    private function fillForm(): void
    {
        $job = $this->job();
        $this->position = $job->position;
        $this->unit = (string) ($job->sim_service_unit_id ?? '');
        $this->purpose = $job->purpose;
        foreach (array_keys(SimJobDescription::SECTIONS) as $section) {
            $this->{$section} = implode("\n", (array) $job->{$section});
        }
        $this->effectiveFrom = $job->effective_from->toDateString();
    }

    public function save(SaveJobDescription $save): void
    {
        $job = $this->persist($save);

        if ($job instanceof SimJobDescription) {
            Flux::toast("Uraian jabatan {$job->job_number} disimpan sebagai draf.", variant: 'success');

            if ($this->jobId === null) {
                $this->redirectRoute('sim.hr.job', [$this->workspace, $job->id], navigate: true);
            }
        }
    }

    public function submit(SaveJobDescription $save, SubmitJobDescription $submit): void
    {
        $job = $this->persist($save);

        if (! $job instanceof SimJobDescription) {
            return;
        }

        if ($this->attempt(fn () => $submit->handle($job)) instanceof SimJobDescription) {
            Flux::toast("Uraian jabatan {$job->job_number} diajukan ke Pimpinan.", variant: 'success');
        }

        if ($this->jobId === null) {
            $this->redirectRoute('sim.hr.job', [$this->workspace, $job->id], navigate: true);
        }
    }

    private function persist(SaveJobDescription $save): ?SimJobDescription
    {
        $this->validate([
            'position' => ['required', 'string', 'max:150'],
            'unit' => ['nullable', 'integer'],
            'purpose' => ['required', 'string', 'max:2000'],
            'duties' => ['required', 'string', 'max:10000'],
            'responsibilities' => ['required', 'string', 'max:10000'],
            'outputs' => ['required', 'string', 'max:10000'],
            'competencies' => ['required', 'string', 'max:10000'],
            'qualifications' => ['required', 'string', 'max:10000'],
            'effectiveFrom' => ['required', 'date_format:Y-m-d'],
        ], [], [
            'position' => 'nama jabatan', 'unit' => 'unit', 'purpose' => 'tujuan jabatan', 'duties' => 'tugas',
            'responsibilities' => 'tanggung jawab', 'outputs' => 'hasil kerja', 'competencies' => 'kompetensi',
            'qualifications' => 'kualifikasi', 'effectiveFrom' => 'tanggal berlaku',
        ]);

        return $this->attempt(fn () => $save->handle([
            'position' => $this->position,
            'sim_service_unit_id' => $this->unit,
            'purpose' => $this->purpose,
            'duties' => $this->duties,
            'responsibilities' => $this->responsibilities,
            'outputs' => $this->outputs,
            'competencies' => $this->competencies,
            'qualifications' => $this->qualifications,
            'effective_from' => $this->effectiveFrom,
        ], $this->jobId !== null ? $this->job() : null));
    }

    public function delete(SaveJobDescription $save): void
    {
        if ($this->jobId === null) {
            return;
        }

        $number = $this->job()->job_number;
        $deleted = $this->attempt(function () use ($save): bool {
            $save->delete($this->job());

            return true;
        });

        if ($deleted === true) {
            Flux::toast("Uraian jabatan {$number} dihapus.", variant: 'success');
            $this->redirectRoute('sim.hr.jobs', $this->workspace, navigate: true);
        }
    }

    public function revise(SaveJobDescription $save): void
    {
        if ($this->jobId === null) {
            return;
        }

        $revision = $this->attempt(fn () => $save->revise($this->job()));
        if ($revision instanceof SimJobDescription) {
            Flux::toast("Versi {$revision->version} ({$revision->job_number}) dibuat sebagai draf. Ubah isinya lalu ajukan lagi.", variant: 'success');
            $this->redirectRoute('sim.hr.job', [$this->workspace, $revision->id], navigate: true);
        }
    }

    public function openApprove(): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal('approve-job')->show();
    }

    public function openReject(): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal('reject-job')->show();
    }

    public function approve(DecideJobDescription $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->job(), $this->decisionNote)) instanceof SimJobDescription) {
            Flux::modal('approve-job')->close();
            Flux::toast('Uraian jabatan disetujui.', variant: 'success');
        }
    }

    public function reject(DecideJobDescription $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->job(), $this->decisionNote)) instanceof SimJobDescription) {
            Flux::modal('reject-job')->close();
            Flux::toast('Uraian jabatan ditolak dan dikembalikan ke Bagian SDM.', variant: 'success');
        }
    }

    private function job(): SimJobDescription
    {
        return SimJobDescription::query()->with(['serviceUnit', 'preparer:id,name', 'decider:id,name'])->findOrFail($this->jobId);
    }

    public function render(JobDescriptionVersions $versions): View
    {
        $job = $this->jobId !== null ? $this->job() : null;
        $canManage = HrAccess::allows(SimAbility::ManageJobDescriptions);
        $history = $job !== null ? $versions->versionsOf($job->position, $job->sim_service_unit_id) : collect();
        $states = $versions->states($history);
        $status = $job?->status;

        return $this->simView('livewire.simulation.hr.job-description-show', $job ? 'Uraian Jabatan '.$job->job_number : 'Susun uraian jabatan', [
            'job' => $job,
            'canEdit' => $canManage && ($job === null || $job->status->isEditable()),
            'canDecide' => $status === JobDescriptionStatus::Submitted && HrAccess::allows(SimAbility::ApproveJobDescriptions),
            'canRevise' => $canManage && $status === JobDescriptionStatus::Approved && $job->version === (int) $history->max('version'),
            'history' => $history,
            'states' => $states,
            'sections' => SimJobDescription::SECTIONS,
            'units' => SimServiceUnit::query()->orderBy('code')->get(),
            'preparerRole' => $job !== null ? SimRole::tryFrom((string) $job->preparer_sim_role)?->label() : null,
            'deciderRole' => $job !== null ? SimRole::tryFrom((string) $job->decider_sim_role)?->label() : null,
            'nextStep' => match ($status) {
                null => 'Tulis nama jabatan, unit, tujuan jabatan, dan lima bagian uraian (satu baris = satu butir), lalu tanggal berlaku. Simpan sebagai draf atau langsung ajukan ke Pimpinan.',
                JobDescriptionStatus::Draft => 'Draf. Periksa isinya, lalu ajukan ke Pimpinan untuk disetujui.',
                JobDescriptionStatus::Submitted => 'Menunggu persetujuan Pimpinan. Isi tidak bisa diubah selama diajukan.',
                JobDescriptionStatus::Rejected => 'Ditolak Pimpinan. Perbaiki sesuai catatan penolakan, lalu ajukan lagi.',
                JobDescriptionStatus::Approved => 'Disetujui dan tidak bisa diubah. Perubahan dibuat sebagai versi baru dengan tanggal berlaku baru; versi ini tetap tersimpan.',
            },
        ]);
    }
}
