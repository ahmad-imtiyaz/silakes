<?php

namespace App\Livewire\Simulation\Records;

use App\Actions\Simulation\MedicalRecords\DecideReleaseRequest;
use App\Actions\Simulation\MedicalRecords\ReleaseRecordCopy;
use App\Actions\Simulation\MedicalRecords\RequestRecordRelease;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Models\Simulation\SimReleaseRequest;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Kerahasiaan & pelepasan informasi: siapa membuka RME (termasuk yang ditolak) dan
 * permintaan salinan RME yang harus disetujui sebelum diserahkan.
 *
 * @property-read Collection<int, SimReleaseRequest> $requests
 * @property-read Collection<int, SimMedicalRecord> $finalRecords
 */
class Privacy extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Url(as: 'ditolak')]
    public bool $deniedOnly = false;

    public string $recordId = '';

    public string $requesterName = '';

    public string $purpose = '';

    public string $rejectId = '';

    public string $rejectReason = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
    }

    public function updatedDeniedOnly(): void
    {
        $this->resetPage();
    }

    /**
     * @return Collection<int, SimReleaseRequest>
     */
    #[Computed]
    public function requests(): Collection
    {
        return SimReleaseRequest::query()
            ->with(['medicalRecord.visit.patient', 'approver'])
            ->latest('id')
            ->limit(30)
            ->get();
    }

    /**
     * @return Collection<int, SimMedicalRecord>
     */
    #[Computed]
    public function finalRecords(): Collection
    {
        return SimMedicalRecord::query()
            ->where('status', MedicalRecordStatus::Final->value)
            ->with('visit.patient')
            ->latest('finalized_at')
            ->get();
    }

    public function openRequest(): void
    {
        $this->reset('recordId', 'requesterName', 'purpose');
        $this->resetValidation();
        Flux::modal('release-request')->show();
    }

    public function submitRequest(RequestRecordRelease $request): void
    {
        $this->validate([
            'recordId' => ['required', 'integer'],
            'requesterName' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:255'],
        ], attributes: ['recordId' => 'RME', 'requesterName' => 'nama pemohon', 'purpose' => 'keperluan']);

        $result = $this->attempt(
            fn () => $request->handle(SimMedicalRecord::query()->findOrFail($this->recordId), $this->requesterName, $this->purpose),
            'Permintaan dicatat dan menunggu persetujuan.',
        );

        if ($result !== null) {
            Flux::modal('release-request')->close();
        }

        unset($this->requests);
    }

    public function approveRequest(int $id, DecideReleaseRequest $decide): void
    {
        $this->attempt(fn () => $decide->handle(SimReleaseRequest::query()->findOrFail($id), true), 'Permintaan disetujui. Salinan siap diserahkan.');
        unset($this->requests);
    }

    public function openReject(int $id): void
    {
        $this->rejectId = (string) $id;
        $this->rejectReason = '';
        $this->resetValidation();
        Flux::modal('reject-request')->show();
    }

    public function rejectRequest(DecideReleaseRequest $decide): void
    {
        $this->validate(['rejectReason' => ['required', 'string', 'max:500']], attributes: ['rejectReason' => 'alasan penolakan']);

        $result = $this->attempt(fn () => $decide->handle(SimReleaseRequest::query()->findOrFail($this->rejectId), false, $this->rejectReason), 'Permintaan ditolak.');

        if ($result !== null) {
            Flux::modal('reject-request')->close();
        }

        unset($this->requests);
    }

    public function releaseCopy(int $id, ReleaseRecordCopy $release): void
    {
        $this->attempt(fn () => $release->handle(SimReleaseRequest::query()->findOrFail($id)), 'Salinan diserahkan dan dicatat di log akses.');
        unset($this->requests);
    }

    public function render(): View
    {
        $logs = SimRecordAccessLog::query()
            ->with(['user', 'medicalRecord.visit.patient'])
            ->when($this->deniedOnly, fn ($q) => $q->where('was_allowed', false))
            ->latest('accessed_at')->latest('id')
            ->paginate(15);

        return $this->simView('livewire.simulation.records.privacy', 'Kerahasiaan RME', [
            'logs' => $logs,
            'deniedCount' => SimRecordAccessLog::query()->where('was_allowed', false)->count(),
            'canRequest' => $this->allows(SimAbility::ManageRecordFiles),
            'canDecide' => $this->allows(SimAbility::ApproveRelease),
        ]);
    }
}
