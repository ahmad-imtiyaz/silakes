<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\EmploymentType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\Concerns\ManagesEmployeeForm;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\EmployeeDocuments;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu "Data Pegawai & Organisasi" (dokumen Bu Arum U-05A: "Catat nomor pegawai, profesi, jabatan,
 * penempatan, jenis hubungan kerja, mulai kerja, dan status aktif. Tautkan ke unit serta pusat biaya."
 * Keluaran: "Daftar pegawai per unit").
 */
class EmployeeIndex extends Component
{
    use InteractsWithSimulation;
    use ManagesEmployeeForm;
    use WithPagination;

    public const TABS = ['pegawai' => 'Pegawai', 'organisasi' => 'Organisasi'];

    #[Url(as: 'tab')]
    public string $tab = 'pegawai';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'profesi')]
    public string $profession = '';

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpen(), 403, 'Halaman ini untuk Bagian SDM dan Kepala Unit (U-05A).');
        HrAccess::applyDueChanges();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'pegawai';
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'unit', 'profession', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Saringan daftar pegawai, dipakai juga oleh cetak daftar pegawai per unit.
     *
     * @return Builder<SimEmployee>
     */
    public static function filtered(string $search, string $unit, string $profession, string $status): Builder
    {
        $term = trim($search);

        return SimEmployee::query()
            ->with(['serviceUnit', 'costCenter'])
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('employee_number', 'like', "%{$term}%")
                ->orWhere('position', 'like', "%{$term}%")))
            ->when(ctype_digit($unit), fn (Builder $q) => $q->where('sim_service_unit_id', (int) $unit))
            ->when($profession !== '', fn (Builder $q) => $q->where('profession', $profession))
            ->when($status === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy(SimServiceUnit::query()->select('code')->whereColumn('sim_service_units.id', 'sim_employees.sim_service_unit_id'))
            ->orderBy('employee_number');
    }

    /**
     * Struktur organisasi: unit → pusat biaya → jumlah pegawai aktif per profesi.
     *
     * @return Collection<int, array{unit: ?SimServiceUnit, active: int, inactive: int, centers: Collection<int, array{center: ?SimCostCenter, professions: array<int>, inactive: int}>}>
     */
    public static function organization(): Collection
    {
        return SimEmployee::query()->with(['serviceUnit', 'costCenter'])->get()
            ->groupBy(fn (SimEmployee $employee) => (int) $employee->sim_service_unit_id)
            ->map(fn (Collection $group) => [
                'unit' => $group->first()?->serviceUnit,
                'active' => $group->where('is_active', true)->count(),
                'inactive' => $group->where('is_active', false)->count(),
                'centers' => $group->groupBy(fn (SimEmployee $employee) => (int) $employee->sim_cost_center_id)
                    ->map(fn (Collection $members) => [
                        'center' => $members->first()?->costCenter,
                        'professions' => $members->where('is_active', true)->countBy('profession')->sortKeys()->all(),
                        'inactive' => $members->where('is_active', false)->count(),
                    ])->sortBy(fn (array $row) => $row['center']->code ?? 'ZZZ')->values(),
            ])
            ->sortBy(fn (array $row) => $row['unit']->code ?? 'ZZZ')
            ->values();
    }

    public function render(EmployeeDocuments $documents): View
    {
        $settings = HrSettings::for($this->workspace);
        $active = SimEmployee::query()->where('is_active', true);

        return $this->simView('livewire.simulation.hr.employee-index', 'Data Pegawai & Organisasi', [
            'tabs' => self::TABS,
            'employees' => $this->tab === 'pegawai' ? self::filtered($this->search, $this->unit, $this->profession, $this->status)->paginate(20) : null,
            'organization' => $this->tab === 'organisasi' ? self::organization() : null,
            'units' => SimServiceUnit::query()->whereHas('employees')->orderBy('code')->get(),
            'professions' => $settings->professionNames(),
            'stats' => [
                'active' => (clone $active)->count(),
                'inactive' => SimEmployee::query()->where('is_active', false)->count(),
                'nonPermanent' => (clone $active)->where('employment_type', '!=', EmploymentType::Permanent->value)->count(),
                'documents' => $documents->reminders($settings->reminderDays)->count(),
            ],
            ...$this->employeeFormOptions(),
        ]);
    }
}
