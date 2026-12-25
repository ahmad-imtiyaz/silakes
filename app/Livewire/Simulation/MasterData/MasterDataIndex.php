<?php

namespace App\Livewire\Simulation\MasterData;

use App\Actions\Simulation\Billing\SetTariff;
use App\Enums\BedClass;
use App\Enums\ReferenceCodeSystem;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimTariff;
use App\Models\Simulation\SimWard;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Data induk bersama (dokumen Bu Arum, komponen bersama): fasilitas, unit layanan, bangsal &
 * tempat tidur, pegawai, penjamin, layanan & tarif, dan kode latihan. Semua peran bisa membaca;
 * hanya Bagian Keuangan yang bisa menetapkan tarif baru.
 *
 * @property-read Collection<int, SimServiceUnit> $units
 * @property-read Collection<int, SimWard> $wards
 * @property-read Collection<int, SimEmployee> $employees
 * @property-read Collection<int, SimDoctorSchedule> $schedules
 * @property-read Collection<int, SimPayer> $payers
 * @property-read Collection<int, SimServiceType> $serviceTypes
 * @property-read LengthAwarePaginator<int, ReferenceCode> $codes
 * @property-read ?SimServiceType $editingType
 */
class MasterDataIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = [
        'unit' => 'Fasilitas & Unit',
        'bangsal' => 'Bangsal & Tempat Tidur',
        'pegawai' => 'Pegawai',
        'jadwal' => 'Jadwal Dokter',
        'penjamin' => 'Penjamin',
        'tarif' => 'Layanan & Tarif',
        'kode' => 'Kode Latihan',
    ];

    public const EMPLOYMENT_TYPES = ['permanent' => 'Tetap', 'contract' => 'Kontrak', 'honorary' => 'Honorer', 'partner' => 'Mitra'];

    #[Url(as: 'tab')]
    public string $tab = '';

    #[Url(as: 'cari')]
    public string $search = '';

    /** Formulir tarif baru. */
    public ?int $serviceTypeId = null;

    public string $payerId = '';

    public string $bedClass = '';

    public string $amount = '';

    public string $validFrom = '';

    public string $reason = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = $this->allows(SimAbility::ManageTariffs) || $this->allows(SimAbility::ManageBilling) ? 'tarif' : 'unit';
        }
    }

    public function updatedTab(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function units(): Collection
    {
        return SimServiceUnit::query()->with('facility')->orderBy('code')->get();
    }

    /**
     * @return Collection<int, SimWard>
     */
    #[Computed]
    public function wards(): Collection
    {
        return SimWard::query()->with(['beds' => fn ($q) => $q->orderBy('code')])->orderBy('code')->get();
    }

    /**
     * @return Collection<int, SimEmployee>
     */
    #[Computed]
    public function employees(): Collection
    {
        $term = trim($this->search);

        return SimEmployee::query()->with('serviceUnit')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('employee_number', 'like', "%{$term}%")
                ->orWhere('profession', 'like', "%{$term}%")
                ->orWhere('position', 'like', "%{$term}%")))
            ->orderBy('employee_number')->get();
    }

    /**
     * Jadwal praktik dokter, urut poli → dokter → hari → jam.
     *
     * @return Collection<int, SimDoctorSchedule>
     */
    #[Computed]
    public function schedules(): Collection
    {
        return SimDoctorSchedule::query()->with(['doctor', 'serviceUnit'])->get()
            ->sortBy(fn (SimDoctorSchedule $s) => sprintf('%s|%s|%d|%s', $s->serviceUnit->name, $s->doctor->name, $s->day_of_week, $s->starts_at))
            ->values();
    }

    /**
     * @return Collection<int, SimPayer>
     */
    #[Computed]
    public function payers(): Collection
    {
        return SimPayer::query()->orderBy('code')->get();
    }

    /**
     * @return Collection<int, SimServiceType>
     */
    #[Computed]
    public function serviceTypes(): Collection
    {
        $term = trim($this->search);

        return SimServiceType::query()
            ->with(['tariffs' => fn ($q) => $q->with('payer')->orderBy('sim_payer_id')->orderBy('bed_class')->orderByDesc('valid_from')])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('category')->orderBy('code')->get();
    }

    /**
     * @return LengthAwarePaginator<int, ReferenceCode>
     */
    #[Computed]
    public function codes(): LengthAwarePaginator
    {
        $term = trim($this->search);

        return ReferenceCode::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")))
            ->orderBy('system')->orderBy('code')->paginate(25);
    }

    #[Computed]
    public function editingType(): ?SimServiceType
    {
        return $this->serviceTypeId !== null ? SimServiceType::query()->find($this->serviceTypeId) : null;
    }

    /**
     * Buka formulir tarif baru. Bila $tariffId diisi, penjamin dan kelasnya mengikuti baris itu.
     */
    public function openTariff(int $serviceTypeId, ?int $tariffId = null): void
    {
        if (! $this->allows(SimAbility::ManageTariffs)) {
            return;
        }

        $this->resetErrorBag();
        $this->serviceTypeId = SimServiceType::query()->findOrFail($serviceTypeId)->id;
        $from = $tariffId !== null ? SimTariff::query()->where('sim_service_type_id', $this->serviceTypeId)->find($tariffId) : null;
        $this->payerId = $from?->sim_payer_id !== null ? (string) $from->sim_payer_id : '';
        $this->bedClass = $from?->bed_class->value ?? '';
        $this->amount = '';
        $this->validFrom = now()->toDateString();
        $this->reason = '';
        unset($this->editingType);

        Flux::modal('set-tariff')->show();
    }

    public function saveTariff(SetTariff $setTariff): void
    {
        $this->resetErrorBag();

        $tariff = $this->attempt(fn () => $setTariff->handle([
            'serviceTypeId' => $this->serviceTypeId,
            'payerId' => $this->payerId !== '' ? (int) $this->payerId : null,
            'bedClass' => $this->bedClass !== '' ? $this->bedClass : null,
            'amount' => $this->amount === '' ? null : (ctype_digit(str_replace('.', '', $this->amount)) ? (int) str_replace('.', '', $this->amount) : $this->amount),
            'validFrom' => $this->validFrom,
            'reason' => trim($this->reason),
        ]));

        if ($tariff instanceof SimTariff) {
            Flux::modal('set-tariff')->close();
            Flux::toast('Tarif '.rupiah($tariff->amount).' berlaku mulai '.$tariff->valid_from->translatedFormat('d M Y').'.', variant: 'success');
            unset($this->serviceTypes);
        }
    }

    public function render(): View
    {
        return $this->simView('livewire.simulation.master-data.master-data-index', 'Data Induk', [
            'facility' => SimFacility::query()->first(),
            'canManageTariffs' => $this->allows(SimAbility::ManageTariffs),
            'bedClasses' => BedClass::cases(),
            'codeSystems' => ReferenceCodeSystem::cases(),
            'today' => now()->toDateString(),
        ]);
    }
}
