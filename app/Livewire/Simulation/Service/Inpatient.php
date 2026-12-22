<?php

namespace App\Livewire\Simulation\Service;

use App\Actions\Simulation\Inpatient\AdmitPatient;
use App\Actions\Simulation\Inpatient\DischargePatient;
use App\Actions\Simulation\Inpatient\MarkBedReady;
use App\Actions\Simulation\Inpatient\TransferBed;
use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Enums\DischargeStatus;
use App\Enums\SimAbility;
use App\Enums\VisitType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimWard;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read ?SimVisit $sourceVisit
 * @property-read Collection<int, SimPayer> $payers
 * @property-read Collection<int, SimAdmission> $activeAdmissions
 * @property-read Collection<int, SimWard> $wards
 * @property-read Collection<int, SimBed> $availableBeds
 * @property-read Collection<int, SimPatient> $patientResults
 */
class Inpatient extends Component
{
    use InteractsWithSimulation;

    /** Kunjungan rawat jalan/IGD yang akan dirawat inap (dari tombol "Rawat inap"). */
    #[Url(as: 'kunjungan')]
    public ?int $visitId = null;

    /** Admisi langsung: pasien dicari di sini. */
    public string $patientSearch = '';

    #[Locked]
    public ?int $directPatientId = null;

    /** Nilai dropdown disimpan sebagai teks ('' = belum dipilih) agar placeholder tampil benar. */
    public string $directPayerId = '';

    public string $bedId = '';

    public string $entitlement = '';

    #[Locked]
    public ?int $admissionId = null;

    public string $newBedId = '';

    public string $transferReason = '';

    public string $dischargeStatus = 'recovered';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();

        if ($this->sourceVisit !== null && $this->allows(SimAbility::ManageAdmission)) {
            Flux::modal('admit')->show();
        }
    }

    /**
     * @return Collection<int, SimWard>
     */
    #[Computed]
    public function wards(): Collection
    {
        return SimWard::query()
            ->with(['beds' => fn ($q) => $q->orderBy('code')->with('activeOccupancy.admission.visit.patient')])
            ->orderBy('name')->get();
    }

    /**
     * @return Collection<int, SimAdmission>
     */
    #[Computed]
    public function activeAdmissions(): Collection
    {
        return SimAdmission::query()->whereNull('discharged_at')
            ->with(['visit.patient', 'visit.payer', 'activeOccupancy.bed.ward'])
            ->orderBy('admitted_at')->get();
    }

    #[Computed]
    public function sourceVisit(): ?SimVisit
    {
        return $this->visitId
            ? SimVisit::query()->with(['patient', 'serviceUnit', 'payer'])->whereKey($this->visitId)->where('visit_type', '!=', VisitType::Inpatient->value)->first()
            : null;
    }

    /**
     * @return Collection<int, SimPatient>
     */
    #[Computed]
    public function patientResults(): Collection
    {
        $term = trim($this->patientSearch);

        return mb_strlen($term) < 2 ? new Collection : SimPatient::query()
            ->where(fn (Builder $q) => $q->where('rm_number', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"))
            ->orderBy('name')->limit(6)->get();
    }

    /**
     * @return Collection<int, SimBed>
     */
    #[Computed]
    public function availableBeds(): Collection
    {
        return SimBed::query()->where('status', BedStatus::Available->value)->with('ward')->orderBy('code')->get();
    }

    /**
     * @return Collection<int, SimPayer>
     */
    #[Computed]
    public function payers(): Collection
    {
        return SimPayer::query()->orderBy('id')->get();
    }

    public function openAdmit(?int $bedId = null): void
    {
        $this->bedId = (string) ($bedId ?? '');
        $this->resetValidation();
        Flux::modal('admit')->show();
    }

    public function chooseDirectPatient(int $id): void
    {
        $patient = SimPatient::query()->findOrFail($id);
        $this->directPatientId = $patient->id;
        $this->directPayerId = (string) ($patient->default_payer_id ?? $this->payers->first()->id ?? '');
        $this->patientSearch = '';
    }

    public function admit(AdmitPatient $admit): void
    {
        $this->validate(['bedId' => ['required', 'integer']], attributes: ['bedId' => 'tempat tidur']);
        $bed = SimBed::query()->findOrFail($this->bedId);
        $entitlement = BedClass::tryFrom($this->entitlement);

        if ($this->sourceVisit) {
            $result = $this->attempt(fn () => $admit->fromVisit($this->sourceVisit, $bed, $entitlement));
        } else {
            $this->validate(['directPatientId' => ['required'], 'directPayerId' => ['required', 'integer']], attributes: ['directPatientId' => 'pasien', 'directPayerId' => 'penjamin']);
            $result = $this->attempt(fn () => $admit->direct(SimPatient::query()->findOrFail($this->directPatientId), SimPayer::query()->findOrFail($this->directPayerId), $bed, $entitlement));
        }

        if ($result !== null) {
            Flux::modal('admit')->close();
            Flux::toast("Pasien menempati {$bed->code}. Nomor kunjungan tetap {$result->visit->visit_number}.", heading: 'Admisi berhasil', variant: 'success');
            $this->reset('visitId', 'bedId', 'entitlement', 'directPatientId', 'directPayerId');
        }
        $this->refreshBoard();
    }

    public function openTransfer(int $admissionId): void
    {
        $this->admissionId = SimAdmission::query()->findOrFail($admissionId)->id;
        $this->reset('newBedId', 'transferReason');
        $this->resetValidation();
        Flux::modal('transfer-bed')->show();
    }

    public function transferBed(TransferBed $transfer): void
    {
        $this->validate(['newBedId' => ['required', 'integer'], 'transferReason' => ['required', 'string', 'max:255']], attributes: ['newBedId' => 'tempat tidur baru', 'transferReason' => 'alasan pindah']);

        $result = $this->attempt(fn () => $transfer->handle(SimAdmission::query()->findOrFail($this->admissionId), SimBed::query()->findOrFail($this->newBedId), $this->transferReason), 'Pasien dipindahkan. Tempat tidur lama berstatus dibersihkan.');

        if ($result !== null) {
            Flux::modal('transfer-bed')->close();
        }
        $this->refreshBoard();
    }

    public function openDischarge(int $admissionId): void
    {
        $this->admissionId = SimAdmission::query()->findOrFail($admissionId)->id;
        $this->dischargeStatus = DischargeStatus::Recovered->value;
        Flux::modal('discharge')->show();
    }

    public function discharge(DischargePatient $discharge): void
    {
        $status = DischargeStatus::tryFrom($this->dischargeStatus) ?? DischargeStatus::Recovered;
        $result = $this->attempt(fn () => $discharge->handle(SimAdmission::query()->findOrFail($this->admissionId), $status), 'Pasien pulang. Biaya kamar dihitung otomatis dan kunjungan siap ditagihkan.');

        if ($result !== null) {
            Flux::modal('discharge')->close();
        }
        $this->refreshBoard();
    }

    public function markReady(int $bedId, MarkBedReady $ready): void
    {
        $bed = SimBed::query()->findOrFail($bedId);
        $this->attempt(fn () => $ready->handle($bed), "{$bed->code} siap dipakai.");
        $this->refreshBoard();
    }

    public function render(): View
    {
        return $this->simView('livewire.simulation.service.inpatient', 'Rawat inap', [
            'canManage' => $this->allows(SimAbility::ManageAdmission),
            'bedClasses' => BedClass::cases(),
            'dischargeStatuses' => DischargeStatus::cases(),
            'currentAdmission' => $this->admissionId ? $this->activeAdmissions->firstWhere('id', $this->admissionId) : null,
        ]);
    }

    private function refreshBoard(): void
    {
        unset($this->wards, $this->activeAdmissions, $this->availableBeds, $this->sourceVisit);
    }
}
