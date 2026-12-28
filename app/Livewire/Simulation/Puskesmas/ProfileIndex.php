<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\SaveFacilityProfile;
use App\Actions\Simulation\Puskesmas\SaveNetworkUnit;
use App\Actions\Simulation\Puskesmas\SaveRegion;
use App\Actions\Simulation\Puskesmas\SaveTargetEstimate;
use App\Enums\NetworkUnitType;
use App\Enums\RegionType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimTargetEstimate;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\Puskesmas\TargetTable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Profil Fasilitas & Wilayah" (dokumen Bu Arum U-06: "Catat identitas Puskesmas, wilayah kerja, desa
 * atau kelurahan, Posyandu dan jejaring, jumlah penduduk, kelompok sasaran, serta sumber dan periode data."
 * Keluaran: "Profil wilayah dan tabel sasaran"). Diubah Pengelola Data.
 */
class ProfileIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['identitas' => 'Identitas', 'wilayah' => 'Wilayah & jejaring', 'sasaran' => 'Tabel sasaran'];

    #[Url(as: 'tab')]
    public string $tab = 'identitas';

    #[Url(as: 'tahun')]
    public string $year = '';

    // Formulir identitas
    public string $pName = '';

    public string $pAddress = '';

    public string $pDistrict = '';

    public string $pRegency = '';

    public string $pCategory = '';

    public string $pHead = '';

    public string $pPhone = '';

    public string $pArea = '';

    public string $pSource = '';

    public string $pYear = '';

    // Formulir desa
    #[Locked]
    public ?int $regionId = null;

    public string $rCode = '';

    public string $rName = '';

    public string $rType = 'village';

    public string $rPopulation = '';

    public string $rHouseholds = '';

    public string $rSource = '';

    public string $rYear = '';

    // Formulir jejaring
    #[Locked]
    public ?int $networkId = null;

    public string $nRegion = '';

    public string $nType = 'posyandu';

    public string $nCode = '';

    public string $nName = '';

    public string $nAddress = '';

    public string $nCadres = '';

    public bool $nActive = true;

    // Formulir tabel sasaran
    public string $eRegion = '';

    public string $eGroup = '';

    public string $eCount = '';

    public string $eSource = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'identitas';
        }
    }

    public function selectedYear(): int
    {
        $year = (int) $this->year;

        return $year >= 2000 && $year <= 2100 ? $year : (int) now()->year;
    }

    public function openProfileForm(): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile)) {
            return;
        }

        $facility = PuskesmasAccess::facility();
        $profile = (array) $facility?->profile;
        $this->resetValidation();
        $this->pName = (string) $facility?->name;
        $this->pAddress = (string) $facility?->address;
        $this->pDistrict = (string) ($profile['district'] ?? '');
        $this->pRegency = (string) ($profile['regency'] ?? '');
        $this->pCategory = (string) ($profile['category'] ?? '');
        $this->pHead = (string) (SimEmployee::query()->where('employee_number', (string) ($profile['head_employee'] ?? ''))->value('id') ?? '');
        $this->pPhone = (string) ($profile['phone'] ?? '');
        $this->pArea = isset($profile['area_km2']) ? (string) $profile['area_km2'] : '';
        $this->pSource = (string) ($profile['data_source'] ?? '');
        $this->pYear = isset($profile['data_year']) ? (string) $profile['data_year'] : '';

        Flux::modal('puskesmas-profile-form')->show();
    }

    public function saveProfile(SaveFacilityProfile $save): void
    {
        $saved = $this->attempt(fn () => $save->handle([
            'name' => $this->pName, 'address' => $this->pAddress, 'district' => $this->pDistrict, 'regency' => $this->pRegency,
            'category' => $this->pCategory, 'head_employee_id' => $this->pHead, 'phone' => $this->pPhone, 'area_km2' => $this->pArea,
            'data_source' => $this->pSource, 'data_year' => $this->pYear,
        ]), 'Identitas Puskesmas disimpan.');

        if ($saved instanceof SimFacility) {
            Flux::modal('puskesmas-profile-form')->close();
        }
    }

    public function openRegionForm(?int $region = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile)) {
            return;
        }

        $model = $region !== null ? SimRegion::query()->findOrFail($region) : null;
        $this->resetValidation();
        $this->regionId = $model?->id;
        $this->rCode = (string) $model?->code;
        $this->rName = (string) $model?->name;
        $this->rType = $model?->type->value ?? RegionType::Village->value;
        $this->rPopulation = (string) ($model->population ?? '');
        $this->rHouseholds = (string) ($model->households ?? '');
        $this->rSource = (string) $model?->data_source;
        $this->rYear = (string) ($model->data_year ?? now()->year);

        Flux::modal('region-form')->show();
    }

    public function saveRegion(SaveRegion $save): void
    {
        $model = $this->regionId !== null ? SimRegion::query()->findOrFail($this->regionId) : null;
        $saved = $this->attempt(fn () => $save->handle([
            'code' => $this->rCode, 'name' => $this->rName, 'type' => $this->rType, 'population' => $this->rPopulation,
            'households' => $this->rHouseholds, 'data_source' => $this->rSource, 'data_year' => $this->rYear,
        ], $model));

        if ($saved instanceof SimRegion) {
            Flux::modal('region-form')->close();
            Flux::toast($model === null ? "{$saved->name} ditambahkan ke wilayah kerja." : "Data {$saved->name} disimpan.", variant: 'success');
        }
    }

    public function openNetworkForm(?int $unit = null, ?int $region = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile)) {
            return;
        }

        $model = $unit !== null ? SimNetworkUnit::query()->findOrFail($unit) : null;
        $this->resetValidation();
        $this->networkId = $model?->id;
        $this->nRegion = (string) ($model->sim_region_id ?? $region ?? '');
        $this->nType = $model?->type->value ?? NetworkUnitType::Posyandu->value;
        $this->nCode = (string) $model?->code;
        $this->nName = (string) $model?->name;
        $this->nAddress = (string) $model?->address;
        $this->nCadres = (string) ($model->cadre_count ?? '');
        $this->nActive = $model->is_active ?? true;

        Flux::modal('network-form')->show();
    }

    public function saveNetwork(SaveNetworkUnit $save): void
    {
        $model = $this->networkId !== null ? SimNetworkUnit::query()->findOrFail($this->networkId) : null;
        $saved = $this->attempt(fn () => $save->handle([
            'sim_region_id' => $this->nRegion, 'type' => $this->nType, 'code' => $this->nCode, 'name' => $this->nName,
            'address' => $this->nAddress, 'cadre_count' => $this->nCadres, 'is_active' => $this->nActive,
        ], $model));

        if ($saved instanceof SimNetworkUnit) {
            Flux::modal('network-form')->close();
            Flux::toast($model === null ? "{$saved->name} ditambahkan." : "Data {$saved->name} disimpan.", variant: 'success');
        }
    }

    public function openEstimateForm(int $region, string $group): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile)) {
            return;
        }

        $estimate = SimTargetEstimate::query()->where('sim_region_id', $region)->where('target_group', $group)->where('year', $this->selectedYear())->first();
        $this->resetValidation();
        $this->eRegion = (string) $region;
        $this->eGroup = $group;
        $this->eCount = (string) ($estimate->estimated_count ?? '');
        $this->eSource = (string) ($estimate->data_source ?? SimTargetEstimate::query()->where('year', $this->selectedYear())->value('data_source') ?? '');

        Flux::modal('estimate-form')->show();
    }

    public function saveEstimate(SaveTargetEstimate $save): void
    {
        $saved = $this->attempt(fn () => $save->handle([
            'sim_region_id' => $this->eRegion, 'target_group' => $this->eGroup, 'year' => $this->selectedYear(),
            'estimated_count' => $this->eCount, 'data_source' => $this->eSource,
        ]), 'Angka tabel sasaran disimpan.');

        if ($saved instanceof SimTargetEstimate) {
            Flux::modal('estimate-form')->close();
        }
    }

    public function render(): View
    {
        $facility = PuskesmasAccess::ensure();
        $settings = PuskesmasSettings::for($this->workspace);
        $regions = SimRegion::query()->with(['networkUnits' => fn ($q) => $q->orderBy('code')])->orderBy('code')->get();
        $units = $regions->flatMap->networkUnits;
        $canManage = PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile);
        $profile = (array) $facility->profile;

        return $this->simView('livewire.simulation.puskesmas.profile-index', 'Profil Fasilitas & Wilayah', [
            'tabs' => self::TABS,
            'facility' => $facility,
            'profile' => $profile,
            'head' => SimEmployee::query()->where('employee_number', (string) ($profile['head_employee'] ?? ''))->first(),
            'regions' => $regions,
            'serviceUnits' => SimServiceUnit::query()->orderBy('code')->get(),
            'stats' => [
                'regions' => $regions->count(),
                'population' => $regions->sum('population'),
                'households' => $regions->sum('households'),
                'networks' => $units->where('is_active', true)->countBy(fn (SimNetworkUnit $unit) => $unit->type->value),
            ],
            'table' => $this->tab === 'sasaran' ? TargetTable::for($this->workspace, $this->selectedYear()) : null,
            'years' => TargetTable::years(),
            'targetGroups' => $settings->targetGroups,
            'canManage' => $canManage,
            'employees' => $canManage ? SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get() : collect(),
            'regionTypes' => RegionType::cases(),
            'networkTypes' => NetworkUnitType::cases(),
        ]);
    }
}
