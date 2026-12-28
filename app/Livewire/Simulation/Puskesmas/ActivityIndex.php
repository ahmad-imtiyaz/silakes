<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\DeactivateProgramTarget;
use App\Actions\Simulation\Puskesmas\ReactivateProgramTarget;
use App\Actions\Simulation\Puskesmas\SaveProgramTarget;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Puskesmas\Concerns\ManagesActivityForm;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\ActivityRegister;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\Puskesmas\TargetDuplicates;
use App\Simulation\Puskesmas\TargetRegister;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu "Pencatatan Kegiatan & Sasaran" (dokumen Bu Arum U-06: "Catat kegiatan dalam dan luar gedung, peserta
 * fiktif, hasil, rujukan, dan tindak lanjut. Gunakan pengenal sasaran untuk membedakan jumlah orang yang
 * dilayani dari jumlah kunjungan." Keluaran: "Register kegiatan dan sasaran").
 * Tab Kegiatan = register kegiatan per bulan (kunjungan vs orang); tab Sasaran = register sasaran SAS-.
 */
class ActivityIndex extends Component
{
    use InteractsWithSimulation;
    use ManagesActivityForm;
    use WithPagination;

    public const TABS = ['kegiatan' => 'Register kegiatan', 'sasaran' => 'Register sasaran'];

    #[Url(as: 'tab')]
    public string $tab = 'kegiatan';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'program')]
    public string $program = '';

    #[Url(as: 'kelompok')]
    public string $group = '';

    #[Url(as: 'desa')]
    public string $region = '';

    #[Url(as: 'posyandu')]
    public string $network = '';

    #[Url(as: 'status')]
    public string $status = 'aktif';

    #[Url(as: 'cari')]
    public string $search = '';

    // Formulir sasaran
    #[Locked]
    public ?int $targetId = null;

    public string $tGroup = '';

    public string $tName = '';

    public string $tSex = 'female';

    public string $tBirth = '';

    public string $tGuardian = '';

    public string $tAddress = '';

    public string $tRegion = '';

    public string $tNetwork = '';

    public string $tPatient = '';

    public string $tRegistered = '';

    public bool $tNotDuplicate = false;

    // Nonaktif / aktif kembali
    #[Locked]
    public ?int $statusTargetId = null;

    public string $statusReason = '';

    public string $statusOriginal = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'kegiatan';
        }

        $this->month = ActivityRegister::month($this->month)->format('Y-m');
        $groups = PuskesmasSettings::for($workspace)->targetGroups;
        if (! isset($groups[$this->group])) {
            $this->group = (string) array_key_first($groups);
        }
        if (! array_key_exists($this->status, TargetRegister::STATUSES)) {
            $this->status = 'aktif';
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'group', 'region', 'network', 'status', 'search'], true)) {
            $this->resetPage();
        }

        if ($property === 'region') {
            $this->network = '';
        }
    }

    public function openTargetForm(?int $target = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::RegisterTargets)) {
            return;
        }

        $model = $target !== null ? SimProgramTarget::query()->findOrFail($target) : null;
        $this->resetValidation();
        $this->targetId = $model?->id;
        $this->tGroup = $model->target_group ?? $this->group;
        $this->tName = (string) $model?->name;
        $this->tSex = $model?->sex->value ?? 'female';
        $this->tBirth = (string) $model?->birth_date?->toDateString();
        $this->tGuardian = (string) $model?->guardian_name;
        $this->tAddress = (string) $model?->address;
        $this->tRegion = (string) ($model->sim_region_id ?? (ctype_digit($this->region) ? $this->region : ''));
        $this->tNetwork = (string) ($model->sim_network_unit_id ?? '');
        $this->tPatient = (string) ($model->sim_patient_id ?? '');
        $this->tRegistered = $model?->registered_on->toDateString() ?? now()->toDateString();
        $this->tNotDuplicate = false;

        Flux::modal('target-form')->show();
    }

    public function updatedTRegion(): void
    {
        $this->tNetwork = '';
    }

    public function saveTarget(SaveProgramTarget $save): void
    {
        $model = $this->targetId !== null ? SimProgramTarget::query()->findOrFail($this->targetId) : null;

        $saved = $this->attempt(fn () => $save->handle([
            'target_group' => $this->tGroup,
            'name' => $this->tName,
            'sex' => $this->tSex,
            'birth_date' => $this->tBirth,
            'guardian_name' => $this->tGuardian,
            'address' => $this->tAddress,
            'sim_region_id' => $this->tRegion,
            'sim_network_unit_id' => $this->tNetwork,
            'sim_patient_id' => $this->tPatient,
            'registered_on' => $this->tRegistered,
            'not_duplicate' => $this->tNotDuplicate,
        ], $model));

        if ($saved instanceof SimProgramTarget) {
            Flux::modal('target-form')->close();
            Flux::toast($model === null ? "Sasaran {$saved->target_number} didata." : "Data {$saved->target_number} disimpan.", variant: 'success');
        }
    }

    public function openDeactivate(int $target, ?int $original = null): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile)) {
            return;
        }

        SimProgramTarget::query()->findOrFail($target);
        $this->resetValidation();
        $this->statusTargetId = $target;
        $this->statusOriginal = (string) ($original ?? '');
        $this->statusReason = $original !== null ? 'Terdata dua kali (data ganda)' : '';

        Flux::modal('target-deactivate')->show();
    }

    public function deactivate(DeactivateProgramTarget $deactivate): void
    {
        $target = SimProgramTarget::query()->findOrFail((int) $this->statusTargetId);
        $original = ctype_digit($this->statusOriginal) ? SimProgramTarget::query()->find((int) $this->statusOriginal) : null;

        $done = $this->attempt(fn () => $deactivate->handle($target, $this->statusReason, $original));

        if ($done instanceof SimProgramTarget) {
            Flux::modal('target-deactivate')->close();
            Flux::toast("Sasaran {$target->target_number} dinonaktifkan".($original ? " sebagai ganda dari {$original->target_number}" : '').'.', variant: 'success');
        }
    }

    public function openReactivate(int $target): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile)) {
            return;
        }

        SimProgramTarget::query()->findOrFail($target);
        $this->resetValidation();
        $this->statusTargetId = $target;
        $this->statusReason = '';

        Flux::modal('target-reactivate')->show();
    }

    public function reactivate(ReactivateProgramTarget $reactivate): void
    {
        $target = SimProgramTarget::query()->findOrFail((int) $this->statusTargetId);

        $done = $this->attempt(fn () => $reactivate->handle($target, $this->statusReason));

        if ($done instanceof SimProgramTarget) {
            Flux::modal('target-reactivate')->close();
            Flux::toast("Sasaran {$target->target_number} diaktifkan kembali.", variant: 'success');
        }
    }

    public function render(TargetDuplicates $duplicates): View
    {
        PuskesmasAccess::ensure();
        $settings = PuskesmasSettings::for($this->workspace);
        $regions = SimRegion::query()->orderBy('code')->get();
        $canRegister = PuskesmasAccess::allows(SimAbility::RegisterTargets);
        $canTidy = PuskesmasAccess::allows(SimAbility::ManagePuskesmasProfile);
        $canRecord = PuskesmasAccess::allows(SimAbility::RecordProgramActivities);
        $data = [
            'canRecord' => $canRecord,
            'tabs' => self::TABS,
            'settings' => $settings,
            'regions' => $regions,
            'canRegister' => $canRegister,
            'canTidy' => $canTidy,
        ];

        if ($this->tab === 'kegiatan') {
            $month = ActivityRegister::month($this->month);
            $activities = ActivityRegister::activities($month, $this->program);
            $data += [
                'monthStart' => $month,
                'activities' => $activities,
                'totals' => ActivityRegister::counts($activities),
                'programs' => SimProgram::query()->orderBy('code')->get(),
            ];
        } else {
            $duplicateGroups = $duplicates->groups($this->group);
            $active = SimProgramTarget::query()->active()->where('target_group', $this->group);
            $data += [
                'targets' => TargetRegister::filtered($this->group, $this->region, $this->network, $this->status, $this->search)->paginate(25),
                'networks' => SimNetworkUnit::query()->when(ctype_digit($this->region), fn ($q) => $q->where('sim_region_id', (int) $this->region))->orderBy('code')->get(),
                'duplicateGroups' => $duplicateGroups,
                'statuses' => TargetRegister::STATUSES,
                'stats' => [
                    'active' => (clone $active)->count(),
                    'byRegion' => (clone $active)->selectRaw('sim_region_id, count(*) as total')->groupBy('sim_region_id')->pluck('total', 'sim_region_id'),
                    'inactive' => SimProgramTarget::query()->where('target_group', $this->group)->where('is_active', false)->count(),
                    'linked' => (clone $active)->whereNotNull('sim_patient_id')->count(),
                ],
            ];
        }

        if ($canRegister) {
            $data += [
                'formNetworks' => SimNetworkUnit::query()->where('is_active', true)->when(ctype_digit($this->tRegion), fn ($q) => $q->where('sim_region_id', (int) $this->tRegion), fn ($q) => $q->whereRaw('1 = 0'))->orderBy('code')->get(),
                'formPatients' => SimPatient::query()->orderBy('rm_number')->get(['id', 'rm_number', 'name']),
            ];
        }

        if ($canRecord) {
            $data += $this->activityFormOptions();
        }

        if ($canTidy && $this->statusTargetId !== null) {
            $statusTarget = SimProgramTarget::query()->find($this->statusTargetId);
            $data += [
                'statusTarget' => $statusTarget,
                'originalOptions' => $statusTarget === null ? collect() : SimProgramTarget::query()->active()->where('target_group', $statusTarget->target_group)
                    ->where('sim_region_id', $statusTarget->sim_region_id)->whereKeyNot($statusTarget->id)->orderBy('target_number')->get(['id', 'target_number', 'name']),
            ];
        }

        return $this->simView('livewire.simulation.puskesmas.activity-index', 'Pencatatan Kegiatan & Sasaran', $data);
    }
}
