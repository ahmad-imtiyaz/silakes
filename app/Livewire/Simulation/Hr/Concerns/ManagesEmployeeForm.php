<?php

namespace App\Livewire\Simulation\Hr\Concerns;

use App\Actions\Simulation\Hr\SaveEmployee;
use App\Enums\EmploymentType;
use App\Enums\SimAbility;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Formulir tambah/ubah pegawai (Bagian SDM), dipakai di daftar pegawai dan detail pegawai.
 * Partial: livewire.simulation.hr.partials.employee-form.
 */
trait ManagesEmployeeForm
{
    #[Locked]
    public ?int $editEmployeeId = null;

    public string $formNumber = '';

    public string $formName = '';

    public string $formProfession = '';

    public string $formPosition = '';

    public string $formUnit = '';

    public string $formCostCenter = '';

    public string $formEmploymentType = 'permanent';

    public string $formStartedOn = '';

    public string $formOvertimeRate = '';

    public bool $formActive = true;

    public function openEmployeeForm(?int $employee = null): void
    {
        if (! HrAccess::allows(SimAbility::ManageEmployees)) {
            return;
        }

        $this->resetValidation();
        $model = $employee !== null ? SimEmployee::query()->findOrFail($employee) : null;

        $this->editEmployeeId = $model?->id;
        $this->formNumber = (string) $model?->employee_number;
        $this->formName = (string) $model?->name;
        $this->formProfession = (string) $model?->profession;
        $this->formPosition = (string) $model?->position;
        $this->formUnit = (string) ($model->sim_service_unit_id ?? '');
        $this->formCostCenter = (string) ($model->sim_cost_center_id ?? '');
        $this->formEmploymentType = $model?->employment_type->value ?? EmploymentType::Permanent->value;
        $this->formStartedOn = $model?->started_on?->toDateString() ?? now()->toDateString();
        $this->formOvertimeRate = $model?->overtime_rate !== null ? (string) (float) $model->overtime_rate : '';
        $this->formActive = $model->is_active ?? true;

        Flux::modal('employee-form')->show();
    }

    public function saveEmployee(SaveEmployee $save): void
    {
        $this->validate([
            'formNumber' => ['required', 'string', 'max:30'],
            'formName' => ['required', 'string', 'max:255'],
            'formProfession' => ['required', 'string', 'max:60'],
            'formPosition' => ['nullable', 'string', 'max:100'],
            'formUnit' => ['required', 'integer'],
            'formCostCenter' => ['nullable', 'integer'],
            'formEmploymentType' => ['required', 'string'],
            'formStartedOn' => ['required', 'date_format:Y-m-d'],
            'formOvertimeRate' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ], [], [
            'formNumber' => 'nomor pegawai', 'formName' => 'nama', 'formProfession' => 'profesi', 'formPosition' => 'jabatan',
            'formUnit' => 'unit penempatan', 'formCostCenter' => 'pusat biaya', 'formEmploymentType' => 'jenis hubungan kerja',
            'formStartedOn' => 'mulai kerja', 'formOvertimeRate' => 'tarif lembur',
        ]);

        $model = $this->editEmployeeId !== null ? SimEmployee::query()->findOrFail($this->editEmployeeId) : null;

        $saved = $this->attempt(fn () => $save->handle([
            'employee_number' => $this->formNumber,
            'name' => $this->formName,
            'profession' => $this->formProfession,
            'position' => $this->formPosition,
            'sim_service_unit_id' => $this->formUnit,
            'sim_cost_center_id' => $this->formCostCenter,
            'employment_type' => $this->formEmploymentType,
            'started_on' => $this->formStartedOn,
            'overtime_rate' => $this->formOvertimeRate,
            'is_active' => $model === null ? true : $this->formActive,
        ], $model));

        if ($saved instanceof SimEmployee) {
            Flux::modal('employee-form')->close();
            Flux::toast($model === null ? "Pegawai {$saved->employee_number} ditambahkan." : "Data {$saved->employee_number} disimpan.", variant: 'success');
        }
    }

    /**
     * Pilihan untuk formulir pegawai (hanya dimuat bila peran boleh mengubah).
     *
     * @return array<string, mixed>
     */
    protected function employeeFormOptions(): array
    {
        if (! HrAccess::allows(SimAbility::ManageEmployees)) {
            return ['canManageEmployees' => false];
        }

        return [
            'canManageEmployees' => true,
            'formProfessions' => HrSettings::for($this->workspace)->professionNames(),
            'formUnits' => SimServiceUnit::query()->orderBy('code')->get(),
            'formCostCenters' => SimCostCenter::query()->where('is_active', true)->orderBy('code')->get(),
            'formEmploymentTypes' => EmploymentType::cases(),
        ];
    }
}
