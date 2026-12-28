<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\JobDescriptionStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimJobDescription;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\JobDescriptionState;
use App\Simulation\Hr\JobDescriptionVersions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Analisis Jabatan" (dokumen Bu Arum U-05A: "Catat tujuan jabatan, tugas, tanggung jawab, hasil
 * kerja, kompetensi dan kualifikasi. Simpan tanggal berlaku serta persetujuan uraian jabatan."
 * Keluaran: "Uraian jabatan terverifikasi").
 */
class JobDescriptionIndex extends Component
{
    use InteractsWithSimulation;

    /** Saringan: keadaan versi disetujui (berlaku/akan berlaku/digantikan) atau status pengajuan. */
    public const FILTERS = [
        'current' => 'Berlaku',
        'upcoming' => 'Akan berlaku',
        'submitted' => 'Menunggu persetujuan',
        'draft' => 'Draf',
        'rejected' => 'Ditolak',
        'superseded' => 'Digantikan versi baru',
    ];

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenPlanning(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');
    }

    /** Tampilkan uraian yang menunggu persetujuan (tombol di pemberitahuan Pimpinan). */
    public function showSubmitted(): void
    {
        $this->status = 'submitted';
    }

    public function render(JobDescriptionVersions $versions): View
    {
        $all = SimJobDescription::query()->with(['serviceUnit', 'preparer:id,name'])->orderBy('position')->orderByDesc('version')->get();
        $states = $versions->states($all);
        $key = fn (SimJobDescription $job): string => isset($states[$job->id]) ? $states[$job->id]->value : $job->status->value;

        $rows = $this->status !== '' && array_key_exists($this->status, self::FILTERS)
            ? $all->filter(fn (SimJobDescription $job) => $key($job) === $this->status)->values()
            : $all;

        return $this->simView('livewire.simulation.hr.job-description-index', 'Analisis Jabatan', [
            'jobs' => $rows,
            'states' => $states,
            'filters' => self::FILTERS,
            'canManage' => HrAccess::allows(SimAbility::ManageJobDescriptions),
            'canApprove' => HrAccess::allows(SimAbility::ApproveJobDescriptions),
            'stats' => [
                'current' => collect($states)->filter(fn (JobDescriptionState $state) => $state === JobDescriptionState::Current)->count(),
                'submitted' => $all->where('status', JobDescriptionStatus::Submitted)->count(),
                'open' => $all->filter(fn (SimJobDescription $job) => $job->status->isEditable())->count(),
            ],
        ]);
    }
}
