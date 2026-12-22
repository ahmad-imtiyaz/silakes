<?php

namespace App\Livewire\Simulation\Service;

use App\Actions\Simulation\Ancillary\OrderAncillary;
use App\Actions\Simulation\Registration\AddVisitService;
use App\Actions\Simulation\Registration\CancelVisit;
use App\Actions\Simulation\Registration\FinishVisit;
use App\Actions\Simulation\Registration\ReferVisit;
use App\Actions\Simulation\Registration\TransferVisitUnit;
use App\Enums\ServiceCategory;
use App\Enums\ServiceUnitType;
use App\Enums\SimAbility;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * @property-read SimVisit $visit
 * @property-read Collection<int, SimServiceType> $manualServices
 * @property-read Collection<int, SimServiceUnit> $ancillaryUnits
 * @property-read Collection<int, SimServiceType> $ancillaryServices
 * @property-read Collection<int, SimServiceUnit> $clinics
 */
class VisitShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $visitId;

    /** Nilai dropdown disimpan sebagai teks ('' = belum dipilih) agar placeholder tampil benar. */
    public string $serviceTypeId = '';

    public string $qty = '1';

    public string $orderUnitId = '';

    public string $orderServiceTypeId = '';

    public string $transferUnitId = '';

    public string $transferReason = '';

    public string $referDestination = '';

    public string $referReason = '';

    public string $cancelReason = '';

    public function mount(SimWorkspace $workspace, int $visit): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        $this->visitId = SimVisit::query()->findOrFail($visit)->id;
    }

    #[Computed]
    public function visit(): SimVisit
    {
        return SimVisit::query()
            ->with([
                'patient', 'serviceUnit', 'doctor', 'payer',
                'services' => fn ($q) => $q->with('serviceType')->orderBy('performed_at')->orderBy('id'),
                'ancillaryOrders' => fn ($q) => $q->with(['serviceUnit', 'serviceType'])->latest('requested_at'),
                'transfers', 'referrals', 'admission.occupancies.bed.ward', 'medicalRecord', 'bill',
            ])
            ->findOrFail($this->visitId);
    }

    /**
     * @return Collection<int, SimServiceType>
     */
    #[Computed]
    public function manualServices(): Collection
    {
        return SimServiceType::query()
            ->whereIn('category', [ServiceCategory::Consultation->value, ServiceCategory::Procedure->value])
            ->orderBy('name')->get();
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function ancillaryUnits(): Collection
    {
        return SimServiceUnit::query()
            ->whereIn('type', [ServiceUnitType::Laboratory->value, ServiceUnitType::Radiology->value, ServiceUnitType::Pharmacy->value])
            ->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Layanan penunjang milik unit terpilih (kode layanan berawalan kode unit, mis. LAB-).
     *
     * @return Collection<int, SimServiceType>
     */
    #[Computed]
    public function ancillaryServices(): Collection
    {
        $unit = $this->ancillaryUnits->firstWhere('id', (int) $this->orderUnitId);
        $all = SimServiceType::query()->where('category', ServiceCategory::Ancillary->value)->orderBy('name')->get();

        if ($unit === null) {
            return new Collection;
        }

        $matching = $all->filter(fn (SimServiceType $type) => Str::startsWith($type->code, $unit->code.'-'));

        return $matching->isNotEmpty() ? $matching->values() : $all;
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function clinics(): Collection
    {
        return SimServiceUnit::query()->where('type', ServiceUnitType::OutpatientClinic->value)
            ->where('is_active', true)->whereKeyNot($this->visit->sim_service_unit_id)->orderBy('name')->get();
    }

    public function updatedOrderUnitId(): void
    {
        $this->orderServiceTypeId = (string) ($this->ancillaryServices->first()->id ?? '');
    }

    public function addService(AddVisitService $add): void
    {
        $this->validate(['serviceTypeId' => ['required', 'integer'], 'qty' => ['required', 'numeric', 'min:0.5', 'max:99']], attributes: ['serviceTypeId' => 'layanan', 'qty' => 'jumlah']);

        $this->attempt(fn () => $add->handle($this->visit, SimServiceType::query()->findOrFail($this->serviceTypeId), (float) $this->qty), 'Layanan dicatat dengan tarif yang berlaku hari ini.');
        $this->reset('serviceTypeId', 'qty');
        $this->refreshVisit();
    }

    public function orderAncillary(OrderAncillary $order): void
    {
        $this->validate(['orderUnitId' => ['required', 'integer'], 'orderServiceTypeId' => ['required', 'integer']], attributes: ['orderUnitId' => 'unit penunjang', 'orderServiceTypeId' => 'pemeriksaan']);

        $this->attempt(fn () => $order->handle(
            $this->visit,
            SimServiceUnit::query()->findOrFail($this->orderUnitId),
            SimServiceType::query()->findOrFail($this->orderServiceTypeId),
        ), 'Permintaan dikirim ke unit penunjang.');
        $this->reset('orderUnitId', 'orderServiceTypeId');
        $this->refreshVisit();
    }

    public function finish(FinishVisit $finish): void
    {
        $this->attempt(fn () => $finish->handle($this->visit), 'Kunjungan selesai. Layanan siap ditagihkan oleh kasir.');
        $this->refreshVisit();
    }

    public function transfer(TransferVisitUnit $transfer): void
    {
        $this->validate(['transferUnitId' => ['required', 'integer'], 'transferReason' => ['nullable', 'string', 'max:255']], attributes: ['transferUnitId' => 'poli tujuan']);

        $result = $this->attempt(fn () => $transfer->handle($this->visit, SimServiceUnit::query()->findOrFail($this->transferUnitId), $this->transferReason ?: null), 'Pasien dialihkan dan mendapat nomor antrean baru.');

        if ($result !== null) {
            Flux::modal('transfer')->close();
            $this->reset('transferUnitId', 'transferReason');
        }
        $this->refreshVisit();
    }

    public function refer(ReferVisit $refer): void
    {
        $this->validate(['referDestination' => ['required', 'string', 'max:255'], 'referReason' => ['nullable', 'string', 'max:255']], attributes: ['referDestination' => 'tujuan rujukan']);

        $result = $this->attempt(fn () => $refer->handle($this->visit, $this->referDestination, $this->referReason ?: null), 'Rujukan keluar dicatat.');

        if ($result !== null) {
            Flux::modal('refer')->close();
            $this->reset('referDestination', 'referReason');
        }
        $this->refreshVisit();
    }

    public function cancel(CancelVisit $cancel): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'max:255']], attributes: ['cancelReason' => 'alasan pembatalan']);

        $result = $this->attempt(fn () => $cancel->handle($this->visit, $this->cancelReason), 'Kunjungan dibatalkan.');

        if ($result !== null) {
            Flux::modal('cancel')->close();
            $this->reset('cancelReason');
        }
        $this->refreshVisit();
    }

    public function render(): View
    {
        $visit = $this->visit;
        $inService = $visit->status === VisitStatus::InService;

        return $this->simView('livewire.simulation.service.visit-show', 'Kunjungan '.$visit->visit_number, [
            'visit' => $visit,
            'can' => [
                'serve' => $inService && $this->allows(SimAbility::ServeVisit),
                'order' => $inService && $this->allows(SimAbility::OrderAncillary),
                'admit' => $inService && $visit->visit_type !== VisitType::Inpatient && $this->allows(SimAbility::ManageAdmission),
                'cancel' => in_array($visit->status, [VisitStatus::Registered, VisitStatus::Waiting], true) && $this->allows(SimAbility::RegisterVisit),
                'transfer' => $inService && $visit->visit_type === VisitType::Outpatient && $this->allows(SimAbility::ServeVisit),
                // U-01 → U-02: kunjungan yang sudah dilayani membuka RME.
                'record' => in_array($visit->status, [VisitStatus::InService, VisitStatus::Done], true) && $this->allows(SimAbility::ViewClinicalContent),
                // U-01 → U-05B: kunjungan selesai menjadi tagihan.
                'bill' => $visit->status === VisitStatus::Done && ($this->allows(SimAbility::ManageBilling) || $this->allows(SimAbility::RecordPayment)),
            ],
            'total' => $visit->services->where('status', '!=', VisitServiceStatus::Cancelled)->sum(fn ($s) => (float) $s->amount),
        ]);
    }

    private function refreshVisit(): void
    {
        unset($this->visit, $this->clinics);
    }
}
