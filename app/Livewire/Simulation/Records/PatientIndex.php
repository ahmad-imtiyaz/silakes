<?php

namespace App\Livewire\Simulation\Records;

use App\Actions\Simulation\MedicalRecords\LendRecordFile;
use App\Actions\Simulation\MedicalRecords\ReturnRecordFile;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimRecordLoan;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Indeks pasien dan berkas fisik: cari pasien, lihat lokasi rak, tracer (sedang dipinjam siapa),
 * riwayat peminjaman, dan riwayat kunjungan beserta status RME-nya.
 *
 * @property-read SimPatient|null $selected
 * @property-read Collection<int, SimServiceUnit> $units
 */
class PatientIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const FILTERS = [
        'all' => 'Semua berkas',
        'out' => 'Sedang dipinjam',
        'overdue' => 'Terlambat kembali',
    ];

    #[Url]
    public string $filter = 'all';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'pasien')]
    public string $patientId = '';

    public string $lendUnitId = '';

    public string $borrowerName = '';

    public string $purpose = '';

    public string $dueAt = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();

        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'all';
        }
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function selected(): ?SimPatient
    {
        if ($this->patientId === '') {
            return null;
        }

        return SimPatient::query()
            ->with([
                'defaultPayer',
                'recordFile.activeLoan.borrowerUnit',
                'recordFile.loans' => fn ($q) => $q->with('borrowerUnit')->latest('out_at')->limit(5),
                'visits' => fn ($q) => $q->with(['serviceUnit', 'medicalRecord'])->latest('registered_at'),
            ])
            ->find((int) $this->patientId);
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function units(): Collection
    {
        return SimServiceUnit::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function selectPatient(int $id): void
    {
        $this->patientId = (string) $id;
        unset($this->selected);
    }

    public function openLend(): void
    {
        $this->reset('lendUnitId', 'borrowerName', 'purpose');
        $this->dueAt = today()->addDay()->toDateString();
        $this->resetValidation();
        Flux::modal('lend')->show();
    }

    public function lend(LendRecordFile $lend): void
    {
        $this->validate([
            'lendUnitId' => ['required', 'integer'],
            'borrowerName' => ['required', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'dueAt' => ['required', 'date'],
        ], attributes: ['lendUnitId' => 'unit peminjam', 'borrowerName' => 'nama peminjam', 'purpose' => 'keperluan', 'dueAt' => 'tanggal harus kembali']);

        $file = $this->selected?->recordFile;
        $result = $file === null ? null : $this->attempt(
            fn () => $lend->handle($file, SimServiceUnit::query()->findOrFail($this->lendUnitId), $this->borrowerName, $this->dueAt, $this->purpose),
            'Berkas dipinjamkan. Tracer terpasang di rak.',
        );

        if ($result !== null) {
            Flux::modal('lend')->close();
        }

        unset($this->selected);
    }

    public function returnFile(int $loanId, ReturnRecordFile $return): void
    {
        $this->attempt(fn () => $return->handle(SimRecordLoan::query()->findOrFail($loanId)), 'Berkas kembali ke rak. Tracer dicabut.');
        unset($this->selected);
    }

    public function render(): View
    {
        $search = trim($this->search);

        $patients = SimPatient::query()
            ->with('recordFile.activeLoan.borrowerUnit')
            ->withCount('visits')
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('rm_number', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")))
            ->when($this->filter === 'out', fn (Builder $q) => $q->whereHas('recordFile.loans', fn (Builder $l) => $l->whereNull('returned_at')))
            ->when($this->filter === 'overdue', fn (Builder $q) => $q->whereHas('recordFile.loans', fn (Builder $l) => $l->whereNull('returned_at')->whereDate('due_at', '<', today())))
            ->orderBy('rm_number')
            ->paginate(10);

        return $this->simView('livewire.simulation.records.patient-index', 'Indeks & Berkas', [
            'patients' => $patients,
            'filters' => self::FILTERS,
            'canManageFiles' => $this->allows(SimAbility::ManageRecordFiles),
            'canOpenRecord' => $this->allows(SimAbility::ViewClinicalContent),
        ]);
    }
}
